<?php

namespace App\Http\Controllers; // this file lives in the App\Http\Controllers folder

use App\Models\Category; // the Category model
use App\Models\Service; // the Service model
use App\Models\User; // the User model (used by the temporary "who is posting?" helper)
use Illuminate\Http\Request; // holds what the user sent (e.g. filters in the URL)
use Illuminate\Support\Facades\Auth; // Laravel's login system (Auth::id() = the logged-in user's id)
use Illuminate\Support\Facades\DB; // Laravel's database helper; we use DB::transaction() for "all or nothing" saving
use Illuminate\Support\Facades\Storage; // Laravel's file storage helper; we use it to delete files if saving fails
use Illuminate\Support\Str; // string helpers; we use Str::uuid() to make random, safe file names
use Illuminate\Validation\Rule; // helper for building validation rules, e.g. Rule::in([...]), Rule::exists(...)
use RuntimeException; // PHP's built-in "something went wrong while running" error; we throw it if a file fails to save
use Throwable; // the parent type of EVERY error/exception in PHP, so "catch (Throwable $e)" catches anything

// handles the service pages
class ServiceController extends Controller
{
    // the filters we read from the URL
    public const FILTERS = ['search', 'category_id', 'location', 'min_price', 'max_price'];

    // The allowed price types for the "Create service" form.
    // LEFT side (key)  = the exact value saved in the services.price_type column
    //                    (these match the comment in the services migration: fixed, starting_from, hourly, negotiable).
    // RIGHT side (value) = the friendly label the user sees in the dropdown.
    // Keeping them in ONE place means the dropdown (create.blade.php) and the validation rule
    // (store() below) can never disagree about what is allowed.
    public const PRICE_TYPES = [
        'fixed'         => 'Fixed price',
        'starting_from' => 'Starting from',
        'hourly'        => 'Per hour',
        'negotiable'    => 'Negotiable',
    ];

    // The statuses a provider can choose when creating a service.
    // The migration also allows "paused", but pausing only makes sense for a service that already
    // exists, so the create form only offers these two.
    //   draft  = saved but hidden from Browse Services (the provider is still working on it)
    //   active = published: visible on Browse Services and on its details page
    public const CREATE_STATUSES = [
        'draft'  => 'Draft (only you can see it)',
        'active' => 'Active (visible to everyone)',
    ];

    // ---------------------------------------------------------------------
    // IMAGE UPLOAD SETTINGS (used by the create form AND by validation in store())
    // ---------------------------------------------------------------------
    // Keeping these numbers in ONE place means the hint text on the form, the JavaScript preview
    // checks and the real server-side rules can never disagree with each other.

    // The most images one service can have. The first one becomes the cover image.
    public const MAX_IMAGES = 5;

    // The biggest size of ONE image, in KILOBYTES. Laravel's "max" rule on a FILE is measured in
    // kilobytes, so 5120 KB = 5 MB (5 x 1024).
    public const MAX_IMAGE_KB = 5120;

    // The only file extensions we accept. Used in two of the rules in store():
    //   - "extensions" checks the END of the file's name (e.g. photo.png -> "png")
    //   - "mimes"      looks INSIDE the file's bytes, works out the real type, and checks that it is one of these
    // A third rule, "mimetypes", uses IMAGE_MIME_TYPES below.
    // Together they mean BOTH the name AND the real content must be an allowed image.
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    // The matching MIME types. A MIME type is the "official" name of a file format,
    // e.g. "image/png". PHP works this out by reading the first bytes of the file (its "magic number"),
    // NOT by trusting the name, so a virus renamed to "cat.jpg" will still be detected as not-an-image.
    // ("jpg" and "jpeg" are the same format, so both use "image/jpeg".)
    public const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    // shows the Browse Services page (/services)
    public function index(Request $request)
    {
        // active services + their provider, category AND images, filtered and sorted.
        // 'images' is loaded here so each card can show its cover photo. Loading it with with()
        // ("eager loading") gets the images for ALL 9 services in ONE extra query, instead of one
        // query per card (that slow pattern is called the "N+1 problem").
        $services = Service::with(['provider', 'category', 'images'])
            ->active()
            ->filter($request->only(self::FILTERS))
            ->sortBy($request->input('sort'))
            ->paginate(9)          // 9 per page
            ->withQueryString();   // keep the filters in the page links

        // active categories for the dropdown and chips
        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get();

        // send everything to the page
        return view('services.index', [
            'services' => $services,
            'categories' => $categories,
        ]);
    }

    // shows one service's details page (/services/{id})
    public function show(int $id)
    {
        // only ACTIVE services can be viewed; drafts, paused or missing ones give a 404 page
        $service = Service::with(['provider', 'category', 'images'])
            ->active()
            ->findOrFail($id);

        // up to 3 other active services in the same category, newest first.
        // 'images' is eager loaded so the Related services cards can show their cover photos too.
        $relatedServices = Service::with(['provider', 'category', 'images'])
            ->active()
            ->where('category_id', $service->category_id)
            ->whereKeyNot($service->id) // leave out the service we are looking at
            ->latest()
            ->take(3)
            ->get();

        // send everything to the page
        return view('services.show', [
            'service' => $service,
            'relatedServices' => $relatedServices,
        ]);
    }

    // =====================================================================
    // CREATE SERVICE
    // =====================================================================

    // create() - shows the empty "Create service" form.
    // Reached by: GET /services/create  (route name "services.create" in routes/web.php),
    // e.g. when the user clicks "Post a service" in the navbar.
    // It does NOT save anything; it only prepares the data the form needs and returns the page.
    public function create()
    {
        // Get the categories for the Category dropdown.
        // where('is_active', true) -> only categories the admin has switched on
        //                             (same rule Browse Services uses, so hidden categories never appear).
        // orderBy('name')          -> alphabetical, so they are easy to find in the list.
        // get()                    -> actually runs the SQL query and returns a collection of Category objects.
        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get();

        // view('services.create', [...]) loads resources/views/services/create.blade.php
        // and passes it three variables. Inside the Blade file they are available as
        // $categories, $priceTypes and $statuses.
        return view('services.create', [
            'categories' => $categories,
            'priceTypes' => self::PRICE_TYPES,     // for the "Price type" dropdown
            'statuses'   => self::CREATE_STATUSES, // for the "Status" radio buttons
            'maxImages'  => self::MAX_IMAGES,      // for the image hint text and the preview script (5)
            'maxImageKb' => self::MAX_IMAGE_KB,    // for the image hint text and the preview script (5120)
        ]);
    }

    // store() - receives the submitted form, checks it, and saves the new service.
    // Reached by: POST /services  (route name "services.store").
    // Laravel fills $request with everything the browser sent (all the form fields).
    // By the time this method runs, Laravel has ALREADY checked the CSRF token (@csrf in the form);
    // a request with a bad/missing token never gets here (the user sees a 419 "Page Expired" error).
    public function store(Request $request)
    {
        // ---------------------------------------------------------------
        // STEP 1: VALIDATE (check the data on the server)
        // ---------------------------------------------------------------
        // Why on the server? Anything in the browser (HTML "required", JavaScript) can be
        // switched off or bypassed, so the server must never trust the form blindly.
        //
        // How $request->validate() works:
        //   - It checks each field against its list of rules (left to right).
        //   - If EVERYTHING passes, it returns ONLY the fields listed below (anything extra the
        //     browser sent, e.g. a sneaky "user_id" field, is thrown away). We store that in $validated.
        //   - If ANYTHING fails, Laravel stops this method immediately and automatically:
        //       a) redirects the browser back to the form page,
        //       b) puts the error messages into $errors (used by @error in the Blade file),
        //       c) flashes the typed input to the session, so old('title') etc. can refill the form.
        //     So none of the code after this line runs when validation fails.
        $validated = $request->validate(
            // ----- argument 1: the RULES for each field -----
            [
                // title: must be filled in, must be text, at most 255 characters
                // (255 = the size of a string() column in the migration, so it always fits).
                'title' => ['required', 'string', 'max:255'],

                // category_id: must be chosen, must be a whole number, AND that id must exist in the
                // categories table with is_active = 1. This stops someone editing the HTML to send a
                // made-up id or the id of a hidden category. (The column itself is a foreign key to
                // categories, so the database would also reject a non-existent id - but with an ugly
                // error. Validating first gives a friendly message instead.)
                'category_id' => [
                    'required',
                    'integer',
                    Rule::exists('categories', 'id')->where('is_active', true),
                ],

                // description: must be filled in, must be text, at least 20 characters so customers get
                // useful information, at most 5000 so nobody pastes a whole book. (The column is text().)
                'description' => ['required', 'string', 'min:20', 'max:5000'],

                // price_type: must be chosen and must be EXACTLY one of the keys of PRICE_TYPES
                // (fixed, starting_from, hourly, negotiable). array_keys() takes just the left-hand side
                // of the array. Rule::in() rejects anything else, e.g. "free" typed in by hand.
                'price_type' => ['required', Rule::in(array_keys(self::PRICE_TYPES))],

                // price: the amount in cedis.
                //   nullable                            -> it may be left empty...
                //   required_unless:price_type,negotiable -> ...BUT it is required unless price_type is "negotiable".
                //                                          (fixed / starting_from / hourly all need a number.)
                //   numeric                             -> must be a number (e.g. 150 or 150.50), not "abc".
                //   min:0                               -> no negative prices.
                //   max:99999999.99                     -> the column is decimal(10, 2): 10 digits in total,
                //                                          2 after the dot, so this is the biggest value that fits.
                'price' => ['nullable', 'required_unless:price_type,negotiable', 'numeric', 'min:0', 'max:99999999.99'],

                // location: where the provider works. Required text, max 255 (string column).
                'location' => ['required', 'string', 'max:255'],

                // availability: OPTIONAL (the column is nullable). If given, it must be text, max 255.
                'availability' => ['nullable', 'string', 'max:255'],

                // status: must be "draft" or "active" (the keys of CREATE_STATUSES).
                'status' => ['required', Rule::in(array_keys(self::CREATE_STATUSES))],

                // ----- IMAGES -----
                // HOW THE FILES GET HERE:
                //   1. The form has enctype="multipart/form-data". That tells the browser to send the form in
                //      "parts": one part per text field and one part per file, with the file's raw bytes inside.
                //      (Without it the browser would only send the file NAME as text, never the file itself.)
                //   2. The file input is called name="images[]". The [] means "this is a LIST", so PHP collects
                //      every chosen file into an array: images[0], images[1], ... in the order they were sent.
                //   3. PHP saves each received file to a temporary folder on the server and Laravel wraps each
                //      one in an UploadedFile object. $request->file('images') gives us that array.
                //   4. The temporary files are deleted automatically at the end of the request, so we MUST
                //      move them to permanent storage (done in STEP 4 below) or they are lost.
                //
                // WHY CHECK ON THE SERVER (not just in the browser)?
                //   The "accept" attribute and the JavaScript preview on the form are only helpers for honest
                //   users. Anyone can switch JavaScript off, edit the HTML, or send a request with a tool like
                //   Postman/curl, skipping the browser completely. Only the server is under our control, so the
                //   server is the place where the rules are really enforced.

                // 'images' = the LIST as a whole:
                //   nullable -> images are optional; a service can be saved with no photos (it then shows the
                //               category icon placeholder, like before).
                //   array    -> it must be a list (images[]), not a single value.
                //   max:5    -> on an ARRAY, "max" counts the items, so at most 5 files.
                'images' => ['nullable', 'array', 'max:' . self::MAX_IMAGES],

                // 'images.*' = EACH file in the list (the * means "every item", so images.0, images.1, ...):
                //   bail       -> stop checking THIS file at its first failed rule, so the user sees one clear
                //                 message per bad file instead of three that all say "wrong type".
                //   file       -> it must be a real file that uploaded successfully (this also catches uploads
                //                 that PHP itself rejected, e.g. the connection broke half way).
                //   image      -> Laravel's general "is this an image" check (looks at the real content).
                //   extensions -> the file NAME must end in .jpg, .jpeg, .png or .webp
                //                 (so "photo.exe" or "photo.php" is refused, even if its content looked like an image).
                //   mimes      -> Laravel reads the file's real bytes, works out its true type, and that type must
                //                 match one of jpg/jpeg/png/webp. So a text file renamed "photo.png" is refused.
                //   mimetypes  -> the same idea, but compares the official MIME type name directly
                //                 (image/jpeg, image/png, image/webp). Together with "extensions" this means
                //                 we check the EXTENSION and the MIME TYPE, as required.
                //   max:5120   -> on a FILE, "max" is in kilobytes: 5120 KB = 5 MB per image.
                'images.*' => [
                    'bail',
                    'file',
                    'image',
                    'extensions:' . implode(',', self::IMAGE_EXTENSIONS),   // becomes "extensions:jpg,jpeg,png,webp"
                    'mimes:' . implode(',', self::IMAGE_EXTENSIONS),        // becomes "mimes:jpg,jpeg,png,webp"
                    'mimetypes:' . implode(',', self::IMAGE_MIME_TYPES),    // becomes "mimetypes:image/jpeg,image/png,image/webp"
                    'max:' . self::MAX_IMAGE_KB,                            // becomes "max:5120"
                ],
            ],

            // ----- argument 2: our own clear ERROR MESSAGES -----
            // Format: 'field.rule' => 'message'. If a rule fails, this text is shown under that field
            // instead of Laravel's default wording.
            [
                'title.required'          => 'Please give your service a title.',
                'title.max'               => 'The title must be 255 characters or fewer.',
                'category_id.required'    => 'Please choose a category.',
                'category_id.integer'     => 'Please choose a category from the list.',
                'category_id.exists'      => 'Please choose a category from the list.',
                'description.required'    => 'Please describe your service.',
                'description.min'         => 'The description must be at least 20 characters, so customers know what you offer.',
                'description.max'         => 'The description must be 5000 characters or fewer.',
                'price_type.required'     => 'Please choose a price type.',
                'price_type.in'           => 'Please choose a price type from the list.',
                'price.required_unless'   => 'Please enter a price (or choose "Negotiable" as the price type).',
                'price.numeric'           => 'The price must be a number, e.g. 150 or 150.50.',
                'price.min'               => 'The price cannot be negative.',
                'price.max'               => 'The price is too large.',
                'location.required'       => 'Please enter where you offer this service, e.g. "East Legon, Accra".',
                'location.max'            => 'The location must be 255 characters or fewer.',
                'availability.max'        => 'Availability must be 255 characters or fewer.',
                'status.required'         => 'Please choose whether to save as a draft or publish it.',
                'status.in'               => 'Please choose Draft or Active.',

                // Image messages.
                // In messages for 'images.*', Laravel replaces :position with the file's place in the list
                // counting from 1 (1st, 2nd ... image), so the user knows WHICH picture is the problem.
                'images.array'            => 'Please upload your images using the image picker.',
                'images.max'              => 'You can upload at most ' . self::MAX_IMAGES . ' images.',
                'images.*.file'           => 'Image :position did not upload properly. Please choose it again.',
                'images.*.uploaded'       => 'Image :position did not upload properly (it may be bigger than 5 MB). Please choose it again.',
                'images.*.image'          => 'Image :position is not a valid image file.',
                'images.*.extensions'     => 'Image :position must be a JPG, JPEG, PNG or WEBP file.',
                'images.*.mimes'          => 'Image :position must really be a JPG, PNG or WEBP image (its content does not match).',
                'images.*.mimetypes'      => 'Image :position must really be a JPG, PNG or WEBP image (its content does not match).',
                'images.*.max'            => 'Image :position is too big. Each image must be 5 MB or smaller.',
            ]
        );

        // IMPORTANT: $validated now contains an 'images' key (the UploadedFile objects) if files were sent.
        // The services table has NO "images" column (images live in their own service_images table),
        // so we take the files OUT of $validated here and handle them separately in STEP 4.
        //   $request->file('images', []) -> the array of UploadedFile objects, or an empty array if none were chosen.
        //   unset(...)                   -> removes the 'images' key so Service::create() only gets real columns.
        $imageFiles = $request->file('images', []);
        unset($validated['images']);

        // ---------------------------------------------------------------
        // STEP 2: TIDY THE DATA
        // ---------------------------------------------------------------
        // A negotiable service has no fixed amount. Even if the user typed a number and then switched
        // to "Negotiable", we save NULL in the price column (the migration comment says
        // "empty when negotiable"). This keeps price sorting on Browse Services correct
        // (negotiable services go last) and formattedPrice() shows "Negotiable".
        if ($validated['price_type'] === 'negotiable') {
            $validated['price'] = null;
        }

        // ---------------------------------------------------------------
        // STEP 3: WORK OUT WHO IS POSTING (the provider)
        // ---------------------------------------------------------------
        // user_id comes from OUR helper, NEVER from the form. Why?
        // If the form had a user_id field, anyone could edit the HTML (browser dev tools) and post a
        // service under someone else's name. The server must decide who the owner is.
        // (Also, user_id is not in the validation rules above, so even if a user_id were sent,
        // $validated would not contain it.)
        $userId = $this->currentUserIdForNow();

        // Safety check: if there are no users in the database at all, we cannot save, because
        // services.user_id must point to a real user (foreign key). Go back to the form, keep what
        // the user typed (withInput), and show the message at the top of the form.
        if ($userId === null) {
            return back()
                ->withInput()
                ->withErrors(['general' => 'No user account exists yet, so the service cannot be saved. Please create a user first.']);
        }

        // Add the owner to the validated data.
        $validated['user_id'] = $userId;

        // ---------------------------------------------------------------
        // STEP 4: SAVE THE SERVICE AND ITS IMAGES ("all or nothing")
        // ---------------------------------------------------------------
        // Saving a service with photos is several separate steps:
        //   a) INSERT one row into services
        //   b) for each photo: copy the file into storage/app/public/services
        //   c) for each photo: INSERT one row into service_images pointing at that file
        // If step (c) failed for the 3rd photo, without protection we would be left with a service that
        // has only 2 photos, or a service row with none - "half saved". We avoid that in two ways:
        //
        //   1. DB::transaction(...) - a database TRANSACTION. Every INSERT inside the function is kept
        //      "on hold". Only if the whole function finishes without an error does the database COMMIT
        //      (make them all permanent at once). If ANY error is thrown inside, the database ROLLS BACK:
        //      every INSERT inside is undone, as if it never happened. Then the error is passed on to us.
        //
        //   2. A transaction only protects the DATABASE - it cannot "un-write" files on the disk.
        //      So we remember the path of every file we save in $storedPaths, and if anything goes wrong
        //      we delete those files ourselves in the catch block below. That way no orphan files are left.

        // the list of files saved to disk so far (empty to start with)
        $storedPaths = [];

        // try { ... } catch { ... } = "try to do this; if an error happens, run the catch part instead of crashing"
        try {
            // DB::transaction(function () { ... }) runs the function inside a transaction and returns
            // whatever the function returns (here: the new $service).
            //   use ($validated, $imageFiles) -> lets the function read these two variables from outside it.
            //   use (&$storedPaths)           -> the & means "by reference": when the function adds paths to
            //                                    $storedPaths, the SAME list outside is changed too, so the
            //                                    catch block below can see which files were already saved.
            $service = DB::transaction(function () use ($validated, $imageFiles, &$storedPaths) {

                // (a) Service::create([...]) builds a new Service object and runs an SQL INSERT into the
                // services table, then returns the saved object (now with its new id).
                // It only fills the columns listed in $fillable in app/Models/Service.php
                // (mass-assignment protection). created_at and updated_at are filled in automatically.
                $service = Service::create($validated);

                // Go through the uploaded files in the order they were sent.
                //   $index = 0 for the first file, 1 for the second, ...
                //   $file  = one UploadedFile object (the temporary file PHP received)
                foreach ($imageFiles as $index => $file) {

                    // (b-1) MAKE A SAFE FILE NAME. We NEVER use the user's original file name, because:
                    //   - it could contain dangerous characters, e.g. "../../index.php" tries to escape the folder,
                    //   - it could end in a trick extension such as "photo.php.jpg",
                    //   - two users could both upload "image.jpg" and the second would overwrite the first,
                    //   - it might reveal private info (e.g. "Kofi_passport_scan.jpg").
                    // Str::uuid() makes a random unique id like "9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d",
                    // so names never clash and can't be guessed.
                    // $file->extension() works out the extension FROM THE FILE'S REAL CONTENT (its MIME type),
                    // not from the name the user gave it, so a real PNG always gets ".png".
                    $fileName = Str::uuid() . '.' . $file->extension();

                    // (b-2) SAVE THE FILE PERMANENTLY.
                    // storeAs(folder, name, disk) copies the temporary upload into:
                    //   disk "public" -> storage/app/public  (set in config/filesystems.php)
                    //   folder        -> services
                    // so the file ends up at storage/app/public/services/<uuid>.png.
                    // It returns the path RELATIVE to the disk, e.g. "services/<uuid>.png", or false if it failed.
                    $path = $file->storeAs('services', $fileName, 'public');

                    // If saving the file failed (e.g. the disk is full or the folder is not writable),
                    // storeAs() returns false. We THROW an error on purpose: that makes DB::transaction()
                    // roll back the service row and any image rows already inserted, and jumps to catch.
                    if ($path === false) {
                        throw new RuntimeException('Could not save an uploaded image.');
                    }

                    // remember this file, so the catch block can delete it if a LATER step fails
                    $storedPaths[] = $path;

                    // (c) SAVE ONE ROW IN service_images for this file.
                    // $service->images() is the hasMany relationship from app/Models/Service.php.
                    // Calling ->create([...]) on it inserts a row and fills service_id = $service->id for us.
                    //   path       -> "services/<uuid>.png" (relative to the public disk). ServiceImage::url()
                    //                 later turns this into a web address: /storage/services/<uuid>.png
                    //   sort_order -> 0 for the first file, 1 for the second, ... The images() relationship
                    //                 sorts by sort_order, so the image with 0 always comes first = the COVER.
                    $service->images()->create([
                        'path'       => $path,
                        'sort_order' => $index,
                    ]);
                }

                // returning the service from the function makes DB::transaction() return it too (after COMMIT)
                return $service;
            });
        } catch (Throwable $e) {
            // We only get here if something inside the try failed. By now DB::transaction() has ALREADY
            // rolled back the database, so no service row and no image rows were kept.

            // Delete any image files that were copied to disk before the error, so no orphan files are left.
            // Storage::disk('public')->delete([...]) accepts a list of paths relative to storage/app/public.
            Storage::disk('public')->delete($storedPaths);

            // report($e) writes the full technical error into storage/logs/laravel.log for the developer,
            // without showing those details to the user.
            report($e);

            // Send the user back to the form with:
            //   withInput()  -> their typed text, so old('title') etc. refill the boxes,
            //   withErrors() -> a friendly message, shown in the red box at the top of the form.
            return back()
                ->withInput()
                ->withErrors(['general' => 'Sorry, your service could not be saved. Nothing was saved, so please try again.']);
        }

        // ---------------------------------------------------------------
        // STEP 5: REDIRECT WITH A SUCCESS MESSAGE
        // ---------------------------------------------------------------
        // We redirect (instead of returning a view) so that refreshing the next page does not
        // re-submit the form and create a duplicate service ("Post/Redirect/Get" pattern).
        // ->with('success', '...') flashes a message into the session for ONE page load;
        // the layout (layouts/services.blade.php) reads session('success') and shows it.

        // A DRAFT cannot be opened on the details page, because show() only finds ACTIVE services
        // (it would give a 404). So for drafts we go back to an empty form with a message instead.
        if ($service->status === 'draft') {
            return redirect()
                ->route('services.create')
                ->with('success', 'Saved as draft: "' . $service->title . '". It is hidden from Browse Services until it is made active.');
        }

        // An ACTIVE service: go to its details page, e.g. /services/42.
        // route('services.show', $service->id) builds that URL from the route name + the new id.
        return redirect()
            ->route('services.show', $service->id)
            ->with('success', 'Your service has been published!');
    }

    // TEMPORARY HELPER - who is creating this service?
    // TODO: replace with Auth::id() when login is merged.
    //
    // Login is being built by a teammate, so for now nobody is logged in. This helper:
    //   1. returns the logged-in user's id if someone IS logged in (Auth::id()), otherwise
    //   2. returns the id of the FIRST user in the users table (lowest id), so we can still test saving.
    // The ?? operator means "use the left side, but if it is null, use the right side instead".
    // value('id') runs the query and returns just the id number (or null if the table is empty).
    // Return type ?int = "an integer, or null".
    // It is private because only this controller should use it.
    private function currentUserIdForNow(): ?int
    {
        return Auth::id() ?? User::orderBy('id')->value('id');
    }
}
