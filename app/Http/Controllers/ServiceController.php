<?php

namespace App\Http\Controllers; // this file lives in the App\Http\Controllers folder

use App\Models\Category; // the Category model
use App\Models\Service; // the Service model
use App\Models\ServiceImage; // the ServiceImage model (one row per photo; used when removing photos and deleting services)
use Illuminate\Database\QueryException;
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

    // ALL the statuses the services migration allows (its comment says: "draft, active or paused").
    // Used by the EDIT form: an existing service can be draft, active or paused, so all three are offered.
    //   paused = it WAS published but the provider has hidden it for now (e.g. on holiday); it keeps its
    //            details and photos and can be reactivated at any time.
    public const STATUSES = [
        'draft'  => 'Draft (only you can see it)',
        'active' => 'Active (visible to everyone)',
        'paused' => 'Paused (hidden for now)',
    ];

    // The ONLY changes the Pause / Reactivate button (updateStatus()) may make.
    // LEFT side  = the status the service has NOW.
    // RIGHT side = the status(es) it may be switched TO by that button.
    //   active -> paused   ("Pause")
    //   paused -> active   ("Reactivate")
    //   draft  -> active   ("Reactivate" on a draft = publish it; all drafts passed the same validation as
    //                       active services when they were saved, so they are complete)
    // Anything not listed (e.g. draft -> paused, or anything -> draft) is blocked with an error message.
    public const STATUS_CHANGES = [
        'active' => ['paused'],
        'paused' => ['active'],
        'draft'  => ['active'],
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
        // A service in a pending or inactive category is not yet a public
        // marketplace listing, even if its own service status is active.
        $activeCategory = fn ($query) => $query->active();

        // active services + their provider, category AND images, filtered and sorted.
        // 'images' is loaded here so each card can show its cover photo. Loading it with with()
        // ("eager loading") gets the images for ALL 9 services in ONE extra query, instead of one
        // query per card (that slow pattern is called the "N+1 problem").
        // Reviews are eager loaded too (see the comments in show() for how the constraint works),
        // so each card can show its average rating without running a query per card.
        $services = Service::with(['provider.individualProfile', 'category', 'images',
            'reviews' => fn ($query) => $query->visible()->latest(), // only VISIBLE reviews, newest first (hidden ones never leave the database)
            'reviews.reviewer', // eager load each review's author, so showing names costs 1 query, not 1 per review
        ])
            ->active()
            ->whereHas('category', $activeCategory)
            ->filter($request->only(self::FILTERS))
            ->sortBy($request->input('sort'))
            ->paginate(9)          // 9 per page
            ->withQueryString();   // keep the filters in the page links

        // Active categories populate both discovery cards and the filter dropdown.
        $categories = Category::active()
            ->withCount(['services as available_services_count' => fn ($query) => $query->where('status', 'active')])
            ->orderBy('name')
            ->get();

        // send everything to the page
        return view('services.index', [
            'services' => $services,
            'categories' => $categories,
            'browseCategories' => $categories->where('available_services_count', '>', 0)->values(),
            'availableServiceCount' => $categories->sum('available_services_count'),
        ]);
    }

    // shows one service's details page (/services/{id})
    public function show(int $id)
    {
        // find the service (with its provider, category and images); a missing id gives a 404 page
        //
        // Reviews: with() accepts an array. A key => closure pair ('reviews' => fn ...) adds a CONSTRAINT to
        // that relationship: $query->visible() is the scope in app/Models/Review.php (status = 'visible'),
        // and latest() sorts newest first. 'reviews.reviewer' (dot notation) then also loads the user who
        // wrote each review. In total: 1 query for reviews + 1 query for reviewers, however many reviews exist.
        $service = Service::with(['provider.individualProfile', 'category', 'images',
            'reviews' => fn ($query) => $query->visible()->latest(), // only VISIBLE reviews, newest first (hidden ones never leave the database)
            'reviews.reviewer', // eager load each review's author, so showing names costs 1 query, not 1 per review
        ])
            ->findOrFail($id);

        // Providers may open a service page only from their own workspace.
        // Return 404 for another owner's listing so the endpoint does not
        // become a way to discover marketplace content by guessing IDs.
        if (Auth::user()?->offersServices() && (int) $service->user_id !== (int) Auth::id()) {
            abort(404);
        }

        // Is the signed-in account the owner of this service?
        // Used below AND sent to the page, which shows the "Edit service" button only to the owner.
        $isOwner = $this->isOwner($service);

        // Visitors may only see ACTIVE services: a draft or paused service gives a 404 page for them,
        // exactly as before. The OWNER may still preview their own draft/paused service, so the
        // "View" button on My services works for every status (the page then shows a "hidden" notice).
        if ($service->status !== 'active' && ! $isOwner) {
            abort(404);
        }

        // A pending or inactive category hides the listing from customers, but
        // does not prevent its owner from reviewing the saved service.
        if (! $isOwner && ($service->category->status !== 'active' || ! $service->category->is_active)) {
            abort(404);
        }

        // up to 3 other active services in the same category, newest first.
        // 'images' is eager loaded so the Related services cards can show their cover photos too.
        // 'reviews' is loaded here as well because the Related services cards show the average rating.
        $relatedQuery = Service::with(['provider.individualProfile', 'category', 'images',
            'reviews' => fn ($query) => $query->visible()->latest(), // only VISIBLE reviews, newest first (hidden ones never leave the database)
            'reviews.reviewer', // eager load each review's author, so showing names costs 1 query, not 1 per review
        ])
            ->active()
            ->whereHas('category', fn ($query) => $query->active())
            ->where('category_id', $service->category_id)
            ->whereKeyNot($service->id) // leave out the service we are looking at
            ->latest()
            ->take(3);

        // A provider's own details page must not expose other providers through
        // its related-list cards. Customers and guests still see marketplace-wide results.
        if (Auth::user()?->offersServices()) {
            $relatedQuery->where('user_id', Auth::id());
        }

        $relatedServices = $relatedQuery->get();

        // send everything to the page
        return view('services.show', [
            'service' => $service,
            'relatedServices' => $relatedServices,
            'isOwner' => $isOwner, // true -> the page shows the owner-only "Edit service" button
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
        // Load active categories for new listings. This shared scope excludes
        // pending and inactive categories from provider choices.
        $categories = Category::active()
            ->orderBy('name')
            ->get();

        // view('services.create', [...]) loads resources/views/services/create.blade.php
        // and passes it three variables. Inside the Blade file they are available as
        // $categories, $priceTypes and $statuses.
        return view('services.create', [
            'categories' => $categories,
            'otherCategoryId' => $categories
                ->first(fn (Category $category) => mb_strtolower($category->name) === 'other')
                ?->id,
            'priceTypes' => self::PRICE_TYPES,     // for the "Price type" dropdown
            'statuses'   => self::CREATE_STATUSES, // for the "Status" radio buttons
            'availabilitySchedule' => ['days' => [], 'start_time' => '', 'end_time' => '', 'legacy' => null],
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
        // The rules and messages now live in serviceRules() and serviceMessages() (further down this file),
        // so that store() (create) and update() (edit) use EXACTLY the same checks and can never drift apart.
        //   array_keys(self::CREATE_STATUSES) -> ['draft', 'active']: a NEW service can only be draft or active.
        //   self::MAX_IMAGES                  -> 5: a new service has no photos yet, so up to 5 can be added.
        $otherCategory = Category::active()
            ->whereRaw('LOWER(name) = ?', ['other'])
            ->first();
        $isOtherCategory = $otherCategory
            && (int) $request->input('category_id') === (int) $otherCategory->id;

        $rules = $this->serviceRules(array_keys(self::CREATE_STATUSES), self::MAX_IMAGES);
        $rules['custom_category_name'] = [
            Rule::requiredIf($isOtherCategory),
            'nullable',
            'string',
            'min:2',
            'max:80',
        ];

        $validated = $request->validate($rules, $this->serviceMessages());

        // Normalize whitespace before duplicate lookup and persistence. The
        // original form value remains in old input if validation later fails.
        $customCategoryName = null;
        if ($isOtherCategory) {
            $normalizedCategoryName = preg_replace(
                '/\s+/',
                ' ',
                trim((string) $validated['custom_category_name'])
            );
            $customCategoryName = is_string($normalizedCategoryName) ? $normalizedCategoryName : '';
            $validated['custom_category_name'] = $customCategoryName;

            if ($customCategoryName === '') {
                return back()
                    ->withInput()
                    ->withErrors(['custom_category_name' => 'Enter a valid category name.']);
            }

            $existingCategory = Category::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($customCategoryName)])
                ->first();

            if ($existingCategory) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'custom_category_name' => 'A category with this name already exists. Choose it from the category list if it is active.',
                    ]);
            }
        }

        // IMPORTANT: $validated now contains an 'images' key (the UploadedFile objects) if files were sent.
        // The services table has NO "images" column (images live in their own service_images table),
        // so we take the files OUT of $validated here and handle them separately in STEP 4.
        //   $request->file('images', []) -> the array of UploadedFile objects, or an empty array if none were chosen.
        //   unset(...)                   -> removes the 'images' key so Service::create() only gets real columns.
        $imageFiles = $request->file('images', []);
        unset($validated['images'], $validated['custom_category_name']);
        $validated['availability'] = Service::encodeAvailability(
            array_values(array_unique($validated['availability_days'])),
            $validated['availability_start'],
            $validated['availability_end']
        );
        unset($validated['availability_days'], $validated['availability_start'], $validated['availability_end']);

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
            $service = DB::transaction(function () use ($validated, $imageFiles, $customCategoryName, $otherCategory, &$storedPaths) {

                if ($customCategoryName !== null && $otherCategory) {
                    // A provider can submit a new label but cannot activate it.
                    // Keeping category and service creation in this transaction
                    // ensures the service never loses its submitted category.
                    $customCategory = Category::create([
                        'name' => $customCategoryName,
                        'type' => $otherCategory->type,
                        'description' => 'Provider-submitted category pending review.',
                        'is_active' => false,
                        'status' => 'pending',
                        'icon_name' => 'shapes',
                    ]);

                    $validated['category_id'] = $customCategory->id;
                }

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

            // The unique category-name index is the final safeguard against two
            // simultaneous submissions passing the earlier duplicate lookup.
            if ($customCategoryName !== null
                && $e instanceof QueryException
                && (int) ($e->errorInfo[1] ?? 0) === 1062) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'custom_category_name' => 'A category with this name was just submitted. Choose it from the category list if it is active.',
                    ]);
            }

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
            $draftMessage = 'Saved as draft: "' . $service->title . '". It is hidden from Browse Services until it is made active.';
            if ($customCategoryName !== null) {
                $draftMessage .= ' Its new category is pending review.';
            }

            return redirect()
                ->route('services.create')
                ->with('success', $draftMessage);
        }

        if ($customCategoryName !== null) {
            return redirect()
                ->route('services.show', $service->id)
                ->with('success', 'Your service was saved. Its new category is pending review and will become visible after approval.');
        }

        // An ACTIVE service: go to its details page, e.g. /services/42.
        // route('services.show', $service->id) builds that URL from the route name + the new id.
        return redirect()
            ->route('services.show', $service->id)
            ->with('success', 'Your service has been published!');
    }

    // =====================================================================
    // MY SERVICES (the provider's own list)
    // =====================================================================

    // myServices() - shows EVERY service that belongs to the current user (draft, active AND paused).
    // Reached by: GET /my-services  (route name "my-services.index" in routes/web.php),
    // e.g. when the user clicks "My services" in the navbar.
    // Browse Services (index) only shows ACTIVE services to everyone; this page is the owner's private
    // "control panel" where they can also see their hidden drafts and paused services and manage them.
    public function myServices()
    {
        // This uses only the authenticated account id; route middleware keeps guests out of this page.
        // We never read the user id from the URL or a form field - then anyone could type another id and
        // see someone else's list. The server decides whose list to show.
        $userId = $this->currentUserIdForNow();

        // If there are no users at all, there is nobody to show services for -> an empty list.
        // collect() makes an empty Collection, so the Blade file can still call ->isEmpty(), ->count() etc.
        if ($userId === null) {
            $services = collect();
        } else {
            // Service::with(['category', 'images'])
            //     -> "eager load" each service's category (for the icon placeholder) and images (for the cover),
            //        in 2 extra queries in total, instead of 2 extra queries PER service (the N+1 problem).
            //        We do NOT load 'provider': every service here belongs to the same person (the viewer).
            // ->where('user_id', $userId)
            //     -> ONLY this user's services. This line is what makes the page private.
            //        Notice there is NO ->active() here (unlike Browse Services), so drafts and paused ones are included.
            // ->latest('updated_at')
            //     -> the most recently changed service first, so something you just edited is at the top.
            // ->get()
            //     -> runs the query and returns a Collection of Service objects.
            $services = Service::with(['category', 'images'])
                ->where('user_id', $userId)
                ->latest('updated_at')
                ->get();
        }

        // countBy('status') counts how many services have each status, e.g. ['active' => 3, 'draft' => 1].
        // The page shows these little totals at the top. A status with no services is simply missing
        // from the array, so the Blade file uses "?? 0" to show 0 for it.
        $statusCounts = $services->countBy('status');

        // load resources/views/my-services/index.blade.php and give it the list and the totals
        return view('my-services.index', [
            'services'     => $services,
            'statusCounts' => $statusCounts,
        ]);
    }

    // =====================================================================
    // EDIT SERVICE (two methods that work as a pair, like create() + store())
    // =====================================================================

    // edit() - shows the "Edit service" form, already filled in with the service's current values.
    // Reached by: GET /services/{service}/edit  (route name "services.edit"), e.g. /services/7/edit.
    //
    // ROUTE MODEL BINDING: the parameter is typed "Service $service" and the route placeholder is called
    // {service} - the SAME name. Because of that, Laravel automatically runs Service::findOrFail(7) for us
    // and hands us the finished Service object. If no service has id 7, Laravel shows a 404 page by itself,
    // so this method never runs with a missing service.
    // (Note: binding does NOT filter by status, so the owner can edit drafts and paused services too.)
    public function edit(Service $service)
    {
        // OWNERSHIP CHECK FIRST (see authorizeOwner() at the bottom of this file).
        // If the viewer is not the owner, this stops everything with a 403 "Forbidden" page,
        // so a stranger never even SEES the form with someone else's data.
        $this->authorizeOwner($service);

        // load() fetches the service's images now (already sorted by sort_order by the images() relationship),
        // so the form can show the existing photos with a remove button on each.
        $service->load('images');

        // same active categories as the create form (only categories the admin has switched on, A-Z)
        $categories = Category::where(function ($query) use ($service) {
            $query->active()
                ->orWhereKey($service->category_id);
        })
            ->orderBy('name')
            ->get();

        // resources/views/services/edit.blade.php. Same variables as the create form, plus:
        //   $service  -> the service being edited (used to pre-fill every field and to list its photos)
        //   STATUSES  -> draft, active AND paused (an existing service may already be paused, so all three are offered)
        return view('services.edit', [
            'service'    => $service,
            'categories' => $categories,
            'priceTypes' => self::PRICE_TYPES,
            'statuses'   => self::STATUSES,
            'availabilitySchedule' => $service->availabilitySchedule(),
            'maxImages'  => self::MAX_IMAGES,
            'maxImageKb' => self::MAX_IMAGE_KB,
        ]);
    }

    // update() - receives the submitted edit form, checks it, and saves the changes.
    // Reached by: PUT /services/{service}  (route name "services.update").
    //
    // WHY "PUT"? In REST style, POST = create something new, PUT = replace/update something that already exists.
    // HTML forms can only send GET or POST, so the edit form sends POST plus a hidden field _method=PUT
    // (written with the Blade directive @method('PUT')). Laravel reads _method and treats the request as PUT,
    // which is how it matches Route::put(...) in routes/web.php. This is called "method spoofing".
    // The CSRF token (@csrf) is checked before this method runs, exactly like for store().
    public function update(Request $request, Service $service)
    {
        // ---------------------------------------------------------------
        // STEP 0: OWNERSHIP - only the owner may change this service (403 otherwise)
        // ---------------------------------------------------------------
        $this->authorizeOwner($service);

        // get the service's current photos (sorted by sort_order) - we need them for the image rules below
        $service->load('images');

        // ---------------------------------------------------------------
        // STEP 1: WHICH EXISTING PHOTOS DID THE USER TICK "REMOVE"?
        // ---------------------------------------------------------------
        // The form sends the ids of the photos to remove as remove_images[] (one hidden checkbox per photo).
        // We must NOT trust these ids: someone could send the id of a photo that belongs to ANOTHER service.
        // So we keep only the ids that really belong to THIS service:
        //   $service->images->pluck('id')         -> the ids of this service's photos, e.g. [11, 12, 13]
        //   (array) $request->input(..., [])     -> what the browser sent (an empty list if nothing was ticked)
        //   array_map('intval', ...)             -> turn "12" (text) into 12 (number) so they compare correctly
        //   ->intersect(...)                     -> keep only ids that appear in BOTH lists
        //   ->values()->all()                    -> a plain PHP array, e.g. [12]
        // (The 'remove_images.*' validation rule below ALSO rejects foreign ids with a message.)
        $removeIds = $service->images->pluck('id')
            ->intersect(array_map('intval', (array) $request->input('remove_images', [])))
            ->values()
            ->all();

        // How many photos will the service KEEP, and so how many NEW ones may be added?
        // Example: it has 4 photos, the user removes 1 -> keeps 3 -> may add 5 - 3 = 2 new ones.
        // max(0, ...) makes sure the number can never go below zero.
        $keptCount = $service->images->count() - count($removeIds);
        $slotsLeft = max(0, self::MAX_IMAGES - $keptCount);

        // ---------------------------------------------------------------
        // STEP 2: VALIDATE - the SAME rules as the create form (serviceRules()), with three differences:
        // ---------------------------------------------------------------
        //   1. status may also be "paused" (array_keys(self::STATUSES) = draft, active, paused).
        //   2. the number of NEW photos is limited to $slotsLeft, so kept + new is never more than 5.
        //   3. two extra rules for the remove_images[] checkboxes.
        $rules = $this->serviceRules(array_keys(self::STATUSES), $slotsLeft, (int) $service->category_id);

        // remove_images: optional; if sent it must be a list.
        $rules['remove_images'] = ['nullable', 'array'];
        // each id in the list must be a whole number AND one of THIS service's own image ids.
        // Rule::in([...]) rejects any id that is not in the list - e.g. an image of someone else's service.
        $rules['remove_images.*'] = ['integer', Rule::in($service->images->pluck('id')->all())];

        // array_merge() takes the shared messages and REPLACES the ones whose key appears again on the right,
        // so these few messages are worded for the edit form.
        $messages = array_merge($this->serviceMessages(), [
            'status.in'              => 'Please choose Draft, Active or Paused.',
            'images.max'             => 'A service can have at most ' . self::MAX_IMAGES . ' photos in total. '
                                      . 'You are keeping ' . $keptCount . ', so you can add up to ' . $slotsLeft . ' more. '
                                      . 'Remove some existing photos first if you want to add more.',
            'remove_images.array'    => 'Something went wrong with the photo checkboxes. Please try again.',
            'remove_images.*.integer'=> 'Something went wrong with the photo checkboxes. Please try again.',
            'remove_images.*.in'     => 'You can only remove photos that belong to this service.',
        ]);

        // Same behaviour as in store(): if anything fails, Laravel redirects back to the EDIT form with
        // $errors and the typed input (old()), and none of the code below runs.
        $validated = $request->validate($rules, $messages);

        // The services table has no "images" or "remove_images" column, so take them out of $validated.
        // The new files are handled separately in STEP 4 (exactly like store()).
        $newFiles = $request->file('images', []);
        unset($validated['images'], $validated['remove_images']);
        $validated['availability'] = Service::encodeAvailability(
            array_values(array_unique($validated['availability_days'])),
            $validated['availability_start'],
            $validated['availability_end']
        );
        unset($validated['availability_days'], $validated['availability_start'], $validated['availability_end']);

        // Same tidy-up as store(): a negotiable service has no amount, so price is saved as NULL.
        if ($validated['price_type'] === 'negotiable') {
            $validated['price'] = null;
        }

        // NOTE: user_id is NOT in the rules, so it is never in $validated and can never be changed here.
        // Nobody can "give" their service to someone else, or "take" someone else's, by editing the HTML.

        // ---------------------------------------------------------------
        // STEP 3: REMEMBER WHICH FILES TO DELETE LATER
        // ---------------------------------------------------------------
        // whereIn('id', $removeIds) on the already-loaded collection -> the ServiceImage objects being removed.
        // pluck('path') -> just their file paths, e.g. ["services/<uuid>.png"].
        // We do NOT delete these files yet - see STEP 5 for why the order matters.
        $removedPaths = $service->images->whereIn('id', $removeIds)->pluck('path')->all();

        // the NEW files saved to disk so far (so we can clean them up if something fails)
        $storedPaths = [];

        // ---------------------------------------------------------------
        // STEP 4: SAVE EVERYTHING IN ONE DATABASE TRANSACTION ("all or nothing")
        // ---------------------------------------------------------------
        // Editing is several separate database changes: update the service row, delete some image rows,
        // renumber the remaining ones, insert rows for new photos. If one of them failed half way, without
        // a transaction we could end up with e.g. the cover photo deleted but the new photos missing.
        // DB::transaction() keeps every change "on hold" and only makes them permanent (COMMIT) if the whole
        // function finishes without an error; if ANY error is thrown, ALL of them are undone (ROLLBACK).
        try {
            DB::transaction(function () use ($service, $validated, $removeIds, $newFiles, &$storedPaths) {

                // (a) save the new text values. update() fills only the $fillable columns from $validated
                //     and runs ONE SQL UPDATE on this row (updated_at is refreshed automatically).
                $service->update($validated);

                // (b) delete the ROWS of the photos the user removed.
                //     ServiceImage::whereKey([...]) -> WHERE id IN (...)
                //     ->where('service_id', ...)   -> and ONLY if it belongs to this service (a second safety net)
                //     ->delete()                   -> one SQL DELETE for all of them
                if (! empty($removeIds)) {
                    ServiceImage::whereKey($removeIds)
                        ->where('service_id', $service->id)
                        ->delete();
                }

                // (c) renumber the photos that are left: 0, 1, 2, ...
                //     $service->images() (WITH brackets) runs a NEW query, so it only returns the rows still in
                //     the table, sorted by their old sort_order. If the cover (0) was removed, the next photo
                //     becomes 0 - i.e. the new cover. update() only runs a query if the number actually changed.
                $keptImages = $service->images()->get();
                foreach ($keptImages as $position => $image) {
                    $image->update(['sort_order' => $position]);
                }

                // (d) add the NEW photos AFTER the kept ones (so the existing cover stays the cover).
                //     Same safe steps as in store(): random UUID file name, extension from the real content,
                //     saved to storage/app/public/services on the "public" disk.
                $nextOrder = $keptImages->count();
                foreach ($newFiles as $file) {
                    $fileName = Str::uuid() . '.' . $file->extension();
                    $path = $file->storeAs('services', $fileName, 'public');

                    // storeAs() returns false if the file could not be written -> throw, so everything rolls back
                    if ($path === false) {
                        throw new RuntimeException('Could not save an uploaded image.');
                    }

                    $storedPaths[] = $path; // remember it for the clean-up in catch

                    // insert the row; ->images()->create() fills service_id for us. $nextOrder++ uses the
                    // current number and THEN adds 1, so the new photos get e.g. 3, 4.
                    $service->images()->create([
                        'path'       => $path,
                        'sort_order' => $nextOrder++,
                    ]);
                }
            });
        } catch (Throwable $e) {
            // The transaction has already rolled back ALL database changes (nothing was changed).
            // A transaction cannot undo files on disk, so delete the NEW files we copied before the error.
            // The REMOVED photos' files were never touched (see STEP 5), so they are all still there - which
            // is correct, because their rows were restored by the rollback.
            Storage::disk('public')->delete($storedPaths);
            report($e); // write the technical details to storage/logs/laravel.log

            return back()
                ->withInput()
                ->withErrors(['general' => 'Sorry, your changes could not be saved. Nothing was changed, so please try again.']);
        }

        // ---------------------------------------------------------------
        // STEP 5: NOW (AFTER the commit) DELETE THE REMOVED PHOTOS' FILES
        // ---------------------------------------------------------------
        // Why only now and not inside the transaction?
        // If we deleted a file inside the transaction and a LATER step failed, the rollback would bring the
        // image ROW back - but the FILE would already be gone, giving a broken picture. By waiting until the
        // database changes are definitely saved, a row and its file are always removed together.
        // Why delete the file at all? The row is only a pointer; without this, the picture would stay on the
        // server forever, using disk space, and could still be opened by anyone who knows its address.
        $this->deleteImageFiles($removedPaths);

        // ---------------------------------------------------------------
        // STEP 6: REDIRECT WITH A SUCCESS MESSAGE (Post/Redirect/Get, like store())
        // ---------------------------------------------------------------
        // An ACTIVE service -> its public details page, so the owner sees the result straight away.
        if ($service->status === 'active') {
            return redirect()
                ->route('services.show', $service->id)
                ->with('success', 'Your changes have been saved.');
        }

        // A draft or paused service is hidden from the public, so go back to My services instead,
        // where the owner can see all their services and their statuses.
        return redirect()
            ->route('my-services.index')
            ->with('success', 'Your changes to "' . $service->title . '" have been saved. It is ' . $service->status . ', so it is hidden from Browse Services.');
    }

    // =====================================================================
    // PAUSE / REACTIVATE
    // =====================================================================

    // updateStatus() - switches a service between "active" and "paused" (and lets a draft be activated).
    // Reached by: PATCH /services/{service}/status  (route name "services.status").
    //
    // WHY "PATCH"? PATCH = change only PART of something (here: just the status column), while PUT (update())
    // replaces the whole service. Like PUT, the button's form sends POST with a hidden _method=PATCH (@method('PATCH')).
    // The form also sends a hidden field status=paused or status=active - the status we want to change TO.
    public function updateStatus(Request $request, Service $service)
    {
        // OWNERSHIP: only the owner may pause or reactivate (403 otherwise)
        $this->authorizeOwner($service);

        // the status the button asked for, e.g. "paused"
        $newStatus = $request->input('status');

        // 1) This button may only ever set "active" or "paused" (never "draft" or anything made up).
        //    in_array(..., true) = strict comparison, so only these exact strings pass.
        if (! in_array($newStatus, ['active', 'paused'], true)) {
            return redirect()
                ->route('my-services.index')
                ->with('error', 'This button can only pause or reactivate a service.');
        }

        // 2) Asking for the status it already has (e.g. the page was open in two tabs and "Pause" was clicked twice).
        if ($service->status === $newStatus) {
            return redirect()
                ->route('my-services.index')
                ->with('error', '"' . $service->title . '" is already ' . $newStatus . '.');
        }

        // 3) Is this change allowed FROM the current status? STATUS_CHANGES (top of this file) lists them:
        //      active -> paused        (Pause)
        //      paused -> active        (Reactivate)
        //      draft  -> active        (Reactivate / publish the draft)
        //    Anything else, e.g. draft -> paused, is blocked with a clear message.
        //    "?? []" means: if the current status is not in the list at all, nothing is allowed.
        if (! in_array($newStatus, self::STATUS_CHANGES[$service->status] ?? [], true)) {
            return redirect()
                ->route('my-services.index')
                ->with('error', 'A ' . $service->status . ' service cannot be changed to ' . $newStatus . '. '
                    . 'Only active services can be paused, and only paused or draft services can be reactivated.');
        }

        // All checks passed: save ONLY the status column (one SQL UPDATE; updated_at is refreshed too).
        $service->update(['status' => $newStatus]);

        // friendly message that explains what the change means for customers
        $message = $newStatus === 'paused'
            ? '"' . $service->title . '" is paused. It is hidden from Browse Services until you reactivate it.'
            : '"' . $service->title . '" is active again and visible on Browse Services.';

        // back to My services, where the badge and button now show the new status
        return redirect()
            ->route('my-services.index')
            ->with('success', $message);
    }

    // =====================================================================
    // DELETE SERVICE
    // =====================================================================

    // destroy() - permanently deletes a service, its image rows AND its image files.
    // Reached by: DELETE /services/{service}  (route name "services.destroy"), from the "Delete" button's
    // confirmation modal on My services. The form sends POST + hidden _method=DELETE (@method('DELETE')).
    // ("destroy" is Laravel's usual name for the delete method of a controller.)
    public function destroy(Service $service)
    {
        // OWNERSHIP: only the owner may delete (403 otherwise). This is the most dangerous action,
        // so it is the most important one to protect on the server.
        $this->authorizeOwner($service);

        // Remember the file paths and the title BEFORE deleting - after the rows are gone we cannot read them.
        // $service->images()->pluck('path') -> runs "SELECT path FROM service_images WHERE service_id = ?"
        $paths = $service->images()->pluck('path')->all();
        $title = $service->title;

        try {
            // TRANSACTION: the image rows and the service row are deleted together or not at all.
            DB::transaction(function () use ($service) {
                // (a) delete the image ROWS first. (The migration also has cascadeOnDelete(), so the database
                //     would remove them automatically - but deleting them ourselves makes the intention clear
                //     and does not depend on the database's foreign-key settings.)
                ServiceImage::where('service_id', $service->id)->delete();

                // (b) delete the service row itself (DELETE FROM services WHERE id = ?)
                $service->delete();
            });
        } catch (Throwable $e) {
            // the rollback has restored both rows, and we have not touched any files yet -> nothing was lost
            report($e);

            return redirect()
                ->route('my-services.index')
                ->with('error', 'Sorry, "' . $title . '" could not be deleted. Please try again.');
        }

        // AFTER the rows are definitely gone, delete the files from storage.
        // Without this the photos would stay on the server forever as "orphan" files: wasting space, and still
        // reachable by anyone who has their /storage/... address, even though the service was deleted.
        // (Same reason as in update(): files are deleted only AFTER the commit, so a failed delete never leaves
        // a row pointing to a missing file.)
        $this->deleteImageFiles($paths);

        // back to My services with a confirmation. The service no longer exists, so we cannot go to its page.
        return redirect()
            ->route('my-services.index')
            ->with('success', '"' . $title . '" has been deleted.');
    }

    // =====================================================================
    // SHARED VALIDATION (used by BOTH store() and update())
    // =====================================================================

    // serviceRules() - the validation rules for the service form.
    // Moved out of store() so the create form and the edit form use the very same rules.
    //   $allowedStatuses -> which status values are allowed (create: draft/active, edit: draft/active/paused)
    //   $maxNewImages    -> how many NEW photos this request may contain (create: 5, edit: 5 minus the photos kept)
    // It is private because only this controller uses it.
    private function serviceRules(array $allowedStatuses, int $maxNewImages, ?int $preservedCategoryId = null): array
    {
        return [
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
                Rule::exists('categories', 'id')->where(function ($query) use ($preservedCategoryId) {
                    $query->where(function ($activeQuery) {
                        $activeQuery->where('status', 'active')
                            ->where('is_active', true);
                    });

                    if ($preservedCategoryId !== null) {
                        $query->orWhere('id', $preservedCategoryId);
                    }
                }),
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

            // contact_phone: optional number customers can call.
            //   nullable        -> may be left empty (empty text is stored as NULL)
            //   max:20          -> the column is varchar(20)
            //   regex           -> only digits, spaces, + and - are allowed (no letters or other symbols)
            'contact_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 +\-]+$/'],

            // Availability is stored as compact JSON in the existing varchar(255) column.
            // Validate the structured inputs here so an end time can never precede its start.
            'availability_days' => ['required', 'array', 'min:1'],
            'availability_days.*' => ['required', Rule::in(array_keys(Service::AVAILABILITY_DAYS))],
            'availability_start' => ['required', 'date_format:H:i'],
            'availability_end' => ['required', 'date_format:H:i', 'after:availability_start'],

            // status: must be one of the statuses the CALLER allows ($allowedStatuses).
            //   store()  passes ['draft', 'active']           (the keys of CREATE_STATUSES)
            //   update() passes ['draft', 'active', 'paused'] (the keys of STATUSES = every value the migration allows)
            // Rule::in() rejects anything else, e.g. "deleted" or "banned" typed in by hand.
            'status' => ['required', Rule::in($allowedStatuses)],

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
            //   max:N    -> on an ARRAY, "max" counts the items, so at most N NEW files in this request.
            //               N = $maxNewImages, worked out by the caller:
            //                 store()  -> 5 (a new service has no photos yet, so all 5 places are free)
            //                 update() -> 5 minus the photos the service is KEEPING, so the TOTAL never goes over 5.
            'images' => ['nullable', 'array', 'max:' . $maxNewImages],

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
        ];
    }

    // serviceMessages() - our own clear error messages for the rules above.
    // Format: 'field.rule' => 'message'. If a rule fails, this text is shown under that field
    // instead of Laravel's default wording. update() replaces a few of them with edit-specific wording.
    private function serviceMessages(): array
    {
        return [
            'title.required'          => 'Please give your service a title.',
            'title.max'               => 'The title must be 255 characters or fewer.',
            'category_id.required'    => 'Please choose a category.',
            'category_id.integer'     => 'Please choose a category from the list.',
            'category_id.exists'      => 'Please choose a category from the list.',
            'custom_category_name.required' => 'Enter the name of the category you need.',
            'custom_category_name.min' => 'The custom category name must be at least 2 characters.',
            'custom_category_name.max' => 'The custom category name must be 80 characters or fewer.',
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
            'contact_phone.max'       => 'The contact phone must be 20 characters or fewer.',
            'contact_phone.regex'     => 'The contact phone can only contain digits, spaces, + and -.',
            'availability_days.required' => 'Choose at least one day that you are available.',
            'availability_days.array' => 'Choose your available days using the weekday options.',
            'availability_days.min' => 'Choose at least one day that you are available.',
            'availability_days.*.in' => 'Choose valid weekdays from the list.',
            'availability_start.required' => 'Enter the time your availability starts.',
            'availability_start.date_format' => 'Enter a valid start time.',
            'availability_end.required' => 'Enter the time your availability ends.',
            'availability_end.date_format' => 'Enter a valid end time.',
            'availability_end.after' => 'The end time must be later than the start time.',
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
        ];
    }

    // =====================================================================
    // OWNERSHIP + FILE HELPERS
    // =====================================================================

    // isOwner() - true if the person viewing is the owner of this service.
    // Used by authorizeOwner() below AND by show() (to decide whether to show the "Edit" button).
    private function isOwner(Service $service): bool
    {
        // Compare against the authenticated account id; guests cannot claim service ownership.
        $user = Auth::user();
        $currentUserId = $this->currentUserIdForNow();

        // Owner = there IS a current user AND their id equals the service's user_id.
        // (int) makes sure we compare number with number (some database drivers return ids as text, e.g. "3"),
        // and === is a strict comparison so there are no surprising PHP type conversions.
        return $user !== null
            && $user->account_type === 'individual'
            && $currentUserId !== null
            && (int) $service->user_id === $currentUserId;
    }

    // authorizeOwner() - stops the request with "403 Forbidden" if the viewer does not own the service.
    //
    // THIS IS THE OWNERSHIP RULE FROM THE PRD: "a provider can only edit, pause/reactivate or delete
    // THEIR OWN services". edit(), update(), updateStatus() and destroy() all call this as their FIRST line.
    //
    // WHY ON THE SERVER, NOT JUST BY HIDING BUTTONS?
    // Hiding the "Edit" / "Delete" buttons for other people's services only changes what the page SHOWS.
    // It does not stop anyone from SENDING the request: a user could type /services/7/edit into the address
    // bar, copy a form from their own service and change the id, or send a DELETE request with a tool like
    // curl or Postman - the buttons are never involved. The server is the only part we fully control, so the
    // check must happen here, on every request, before anything is shown or changed.
    //
    // WHY 403 (and not 404)? 403 "Forbidden" means "this exists, but you are not allowed to do this", which
    // is the honest answer and makes the reason clear when testing.
    // abort(403, '...') immediately stops the request and Laravel shows its 403 error page; no code after it runs.
    private function authorizeOwner(Service $service): void
    {
        if (! $this->isOwner($service)) {
            abort(403, 'You can only manage your own services.');
        }
    }

    // deleteImageFiles() - deletes image files from the "public" disk (storage/app/public).
    // Used by update() (removed photos) and destroy() (all photos of a deleted service).
    private function deleteImageFiles(array $paths): void
    {
        // Some demo/seeded images are full web addresses (http...) instead of files we stored
        // (ServiceImage::url() handles both). Those are not on our disk, so we skip them.
        // array_filter keeps only the paths for which the function returns true; empty paths are skipped too.
        $localPaths = array_filter($paths, fn ($path) => $path && ! str_starts_with($path, 'http'));

        // delete() accepts a list of paths relative to storage/app/public, e.g. "services/<uuid>.png".
        // A file that is already missing is simply skipped (no error).
        if (! empty($localPaths)) {
            Storage::disk('public')->delete($localPaths);
        }
    }

    // Return the authenticated user's id; guests use only the public browse and details pages.
    private function currentUserIdForNow(): ?int
    {
        return Auth::id();
    }
}
