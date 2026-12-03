<?php

namespace App\Http\Controllers; // this file lives in the App\Http\Controllers folder

use App\Models\Category; // the Category model
use App\Models\Service; // the Service model
use App\Models\User; // the User model (used by the temporary "who is posting?" helper)
use Illuminate\Http\Request; // holds what the user sent (e.g. filters in the URL)
use Illuminate\Support\Facades\Auth; // Laravel's login system (Auth::id() = the logged-in user's id)
use Illuminate\Validation\Rule; // helper for building validation rules, e.g. Rule::in([...]), Rule::exists(...)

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

    // shows the Browse Services page (/services)
    public function index(Request $request)
    {
        // active services + their provider and category, filtered and sorted
        $services = Service::with(['provider', 'category'])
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

        // up to 3 other active services in the same category, newest first
        $relatedServices = Service::with(['provider', 'category'])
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
            ]
        );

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
        // STEP 4: SAVE TO THE DATABASE
        // ---------------------------------------------------------------
        // Service::create([...]) builds a new Service object and runs an SQL INSERT into the
        // services table, then returns the saved object (now with its new id).
        // It only fills the columns listed in $fillable in app/Models/Service.php
        // (mass-assignment protection). created_at and updated_at are filled in automatically.
        $service = Service::create($validated);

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
