<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\ApplicantController; // employers managing applicants (Person 3)
use App\Http\Controllers\ApplicationController; // applying for jobs + CV downloads (Person 3)
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\EmployerDashboardController; // the employer dashboard (Person 3)
use App\Http\Controllers\IndividualProfileController;
use App\Http\Controllers\OpportunityController; // the controller for job pages (Person 3)
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController; // saving reviews written on service pages
use App\Http\Controllers\ServiceController; // the controller for service pages
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});

// Registration routes
Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');

Route::post('/register', [RegisterController::class, 'register'])->name('register.store');

// Login routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');

Route::post('/login', [LoginController::class, 'login'])->name('login.store');

// Logout route
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Forgot Password routes
Route::get('/forgot-password', [ForgotPasswordController::class, 'showForgotPasswordForm'])
    ->name('password.request');

Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLink'])
    ->name('password.email');

// Reset Password routes
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetPasswordForm'])
    ->name('password.reset');

Route::post('/reset-password', [ResetPasswordController::class, 'resetPassword'])
    ->name('password.update');

// Profile display route for both account types
Route::get('/profile', [ProfileController::class, 'show'])
    ->middleware('auth')
    ->name('profile.show');

// Individual profile editing routes
Route::middleware(['auth', 'account.type:individual'])->group(function () {
    Route::get('/profile/edit', [IndividualProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::put('/profile', [IndividualProfileController::class, 'update'])
        ->name('profile.update');
});

// Business profile editing routes
Route::middleware(['auth', 'account.type:business'])->group(function () {
    Route::get('/business-profile/edit', [BusinessProfileController::class, 'edit'])
        ->name('business-profile.edit');

    Route::put('/business-profile', [BusinessProfileController::class, 'update'])
        ->name('business-profile.update');
});
// Browse Services page
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');

// ---------------------------------------------------------------------------
Route::middleware(['auth', 'account.type:business'])->group(function () {
    // Service creation and management require a signed-in business account.

// CREATE SERVICE (two routes that work as a pair)
// ---------------------------------------------------------------------------
// How a request reaches the controller:
//   1. The browser asks for a URL, e.g. GET http://.../services/create
//   2. Laravel reads this file from top to bottom and finds the FIRST route whose
//      method (GET/POST) and path match.
//   3. It then calls the controller method named in the square brackets,
//      e.g. [ServiceController::class, 'create'] means "run create() in ServiceController".
//
// IMPORTANT ORDER: /services/create is written BEFORE /services/{id}.
// Laravel stops at the first match, and {id} is a placeholder that could match any word.
// If {id} came first, the word "create" could be treated as a service id and we would
// get the details page (or a 404) instead of the form. Putting create first avoids that.
// (The {id} route below also only accepts numbers, which is a second safety net.)

// Route 1 - SHOW THE EMPTY FORM
// GET  /services/create  ->  ServiceController@create
// GET is used because the browser is only *reading* a page, not changing any data.
// ->name('services.create') gives the route a nickname, so in Blade we can write
// route('services.create') instead of typing the URL by hand. If the URL ever changes,
// every link still works because they all use the name.
Route::get('/services/create', [ServiceController::class, 'create'])->name('services.create');

// Route 2 - RECEIVE THE SUBMITTED FORM AND SAVE IT
// POST /services  ->  ServiceController@store
// POST is used because this request *changes data* (it adds a new row to the services table).
// The form in create.blade.php has method="POST" and action="{{ route('services.store') }}",
// so pressing "Save service" sends the typed data here.
// Laravel automatically checks the form's hidden CSRF token on every POST in this file
// (web routes); if the token is missing or wrong, the request is rejected with a 419 error.
Route::post('/services', [ServiceController::class, 'store'])->name('services.store');

// ---------------------------------------------------------------------------
// MY SERVICES (the provider's own list: draft, active AND paused)
// ---------------------------------------------------------------------------
// GET /my-services  ->  ServiceController@myServices
// GET because it only READS data. It shows only the current user's services; the controller decides
// who "the current user" is (never the URL), so nobody can view someone else's list.
// ROUTE ORDER: this is a fixed, specific path, so it is written BEFORE the /services/{...} placeholder
// routes below. It starts with /my-services (not /services/...), so it could never be mistaken for a
// service id anyway - keeping all fixed paths together at the top is simply the safe habit.
Route::get('/my-services', [ServiceController::class, 'myServices'])->name('my-services.index');

// ---------------------------------------------------------------------------
// EDIT / PAUSE-REACTIVATE / DELETE A SERVICE
// ---------------------------------------------------------------------------
// ROUTE MODEL BINDING: these routes use the placeholder {service} and the controller methods have a
// parameter "Service $service" with the SAME name. Laravel sees that and automatically loads the service
// with that id from the database (like Service::findOrFail($id)) and passes the object in. If the id does
// not exist, Laravel returns a 404 page by itself, before our code runs.
// ->whereNumber('service') only accepts digits, so e.g. /services/create/edit or /services/abc can never match.
//
// METHOD SPOOFING: HTML forms can only send GET or POST. To send PUT, PATCH or DELETE, the form uses
// method="POST" plus the Blade directive @method('PUT') (or 'PATCH' / 'DELETE'). That adds a hidden field
// <input type="hidden" name="_method" value="PUT">. Laravel reads _method and treats the request as PUT,
// so it matches Route::put(...) below.
//
// CSRF: PUT, PATCH and DELETE change data, so - just like POST - Laravel checks the hidden @csrf token
// on every one of them and rejects the request (419) if it is missing or wrong.
//
// OWNERSHIP: every one of these four controller methods first checks that the current user owns the
// service, and stops with 403 Forbidden if not (see authorizeOwner() in ServiceController).

// GET /services/7/edit -> ServiceController@edit : show the edit form, pre-filled with service 7's values.
// It has an extra "/edit" segment, so it never clashes with /services/create or /services/{id}.
Route::get('/services/{service}/edit', [ServiceController::class, 'edit'])
    ->whereNumber('service')
    ->name('services.edit');

// PUT /services/7 -> ServiceController@update : save the edited form.
// PUT = "replace this existing thing with the new version". Same URL as the details page, but a different
// METHOD (PUT, not GET), so Laravel never confuses the two.
Route::put('/services/{service}', [ServiceController::class, 'update'])
    ->whereNumber('service')
    ->name('services.update');

// PATCH /services/7/status -> ServiceController@updateStatus : the Pause / Reactivate buttons.
// PATCH = "change only PART of this thing" - here just the status column (active <-> paused).
Route::patch('/services/{service}/status', [ServiceController::class, 'updateStatus'])
    ->whereNumber('service')
    ->name('services.status');

// DELETE /services/7 -> ServiceController@destroy : delete the service, its image rows and image files.
// Sent by the form inside the "Are you sure?" confirmation modal on My services.
Route::delete('/services/{service}', [ServiceController::class, 'destroy'])
    ->whereNumber('service')
    ->name('services.destroy');

});

// ---------------------------------------------------------------------------
// SUBMIT A REVIEW
// ---------------------------------------------------------------------------
// POST /services/7/reviews -> ReviewController@store : save a new review for service 7.
// POST because it CREATES a new row in the reviews table. The form on the service page sends it.
// ->middleware('auth'): this is Laravel's real login check (set up by Person 1). A guest is redirected to
//   the login page and the review is never saved. Any signed-in account type may use it; WHO may review
//   WHICH service is decided inside the controller by Review::userCanReview() (one place for the rule).
// {service} + "Service $service" in the controller = route model binding (Laravel loads service 7, or 404).
// ->whereNumber('service') only accepts digits. CSRF: the form's @csrf token is checked automatically (419 if missing).
// Placed outside the business-only group above, because customers (individual accounts) write reviews.
Route::post('/services/{service}/reviews', [ReviewController::class, 'store'])
    ->middleware('auth')
    ->whereNumber('service')
    ->name('reviews.store');

// Service details page
// ROUTE ORDER: this GET /services/{id} placeholder route stays LAST among the /services/... GET routes,
// after the specific ones (/services/create, /services/{service}/edit), so a fixed word is never read as an id., e.g. /services/5 (only numbers, so it never clashes with other /services/... URLs)
Route::get('/services/{id}', [ServiceController::class, 'show'])
    ->whereNumber('id')
    ->name('services.show');

// ===========================================================================
// JOBS & EMPLOYER MANAGEMENT (Person 3)
// ===========================================================================
// In the code a job is called an "Opportunity", because Laravel already uses the word "Job"
// for background tasks. The web addresses still say /jobs, because that is what users expect.

// Browse Jobs page: GET /jobs -> OpportunityController@index
// Public (no login needed): anyone can look for jobs. Only published, not-expired jobs are shown.
Route::get('/jobs', [OpportunityController::class, 'index'])->name('jobs.index');

// ---------------------------------------------------------------------------
// EMPLOYER ONLY: post, edit, publish/close/reopen jobs
// ---------------------------------------------------------------------------
// middleware = checks that run BEFORE the controller:
//   'auth'                  -> must be logged in (otherwise Laravel sends them to /login, then back here)
//   'account.type:business' -> must be a business account (otherwise 403 Forbidden)
// Inside the controller we ALSO check that the job belongs to them (authorizeOwner()).
Route::middleware(['auth', 'account.type:business'])->group(function () {

    // GET /jobs/create -> the empty form. Written BEFORE /jobs/{opportunity} (good habit; whereNumber also protects it)
    Route::get('/jobs/create', [OpportunityController::class, 'create'])->name('jobs.create');

    // POST /jobs -> save a new job (POST = create something new)
    Route::post('/jobs', [OpportunityController::class, 'store'])->name('jobs.store');

    // GET /jobs/3/edit -> the form, filled in
    Route::get('/jobs/{opportunity}/edit', [OpportunityController::class, 'edit'])
        ->whereNumber('opportunity')->name('jobs.edit');

    // PUT /jobs/3 -> save the edited job (PUT = replace an existing thing; the form fakes it with @method('PUT'))
    Route::put('/jobs/{opportunity}', [OpportunityController::class, 'update'])
        ->whereNumber('opportunity')->name('jobs.update');

    // PATCH /jobs/3/status -> Publish / Close / Reopen (PATCH = change only PART of it, here the status)
    Route::patch('/jobs/{opportunity}/status', [OpportunityController::class, 'updateStatus'])
        ->whereNumber('opportunity')->name('jobs.status');

    // GET /employer/dashboard -> the employer's own jobs with application counts
    Route::get('/employer/dashboard', [EmployerDashboardController::class, 'index'])->name('employer.dashboard');

    // GET /jobs/3/applicants -> everyone who applied to job 3 (only if job 3 is theirs)
    Route::get('/jobs/{opportunity}/applicants', [ApplicantController::class, 'index'])
        ->whereNumber('opportunity')->name('jobs.applicants');

    // PATCH /applications/5/status -> change one applicant's status (sent by Fetch, answers with JSON)
    Route::patch('/applications/{application}/status', [ApplicantController::class, 'updateStatus'])
        ->whereNumber('application')->name('applicants.status');

    // PATCH /applications/5/notes -> save the employer's private notes (sent by Fetch, answers with JSON)
    Route::patch('/applications/{application}/notes', [ApplicantController::class, 'updateNotes'])
        ->whereNumber('application')->name('applicants.notes');
});

// ---------------------------------------------------------------------------
// JOB SEEKERS ONLY: apply for a job (3 steps: form -> review -> submit)
// ---------------------------------------------------------------------------
// 'auth' -> a visitor is sent to /login first, and Laravel brings them back here afterwards
// 'account.type:individual' -> business accounts get 403 (they post jobs, they don't apply)
Route::middleware(['auth', 'account.type:individual'])->group(function () {

    // GET /jobs/3/apply -> the form (CV upload + cover letter)
    Route::get('/jobs/{opportunity}/apply', [ApplicationController::class, 'create'])
        ->whereNumber('opportunity')->name('applications.create');

    // POST /jobs/3/apply/review -> check the form, keep the CV temporarily, show the review page
    Route::post('/jobs/{opportunity}/apply/review', [ApplicationController::class, 'review'])
        ->whereNumber('opportunity')->name('applications.review');

    // POST /jobs/3/apply -> "Submit application": actually save it
    Route::post('/jobs/{opportunity}/apply', [ApplicationController::class, 'store'])
        ->whereNumber('opportunity')->name('applications.store');

    // GET /my-applications -> the job seeker's own applications with their status timelines
    Route::get('/my-applications', [ApplicationController::class, 'index'])->name('applications.index');

    // PATCH /applications/5/withdraw -> the applicant takes their application back
    Route::patch('/applications/{application}/withdraw', [ApplicationController::class, 'withdraw'])
        ->whereNumber('application')->name('applications.withdraw');
});

// GET /applications/5/cv -> download a CV. Only 'auth' here, because BOTH the applicant and the employer
// may download it; the controller checks it is one of those two (403 for anyone else).
Route::get('/applications/{application}/cv', [ApplicationController::class, 'downloadCv'])
    ->middleware('auth')
    ->whereNumber('application')
    ->name('applications.cv');

// Job details page: GET /jobs/3 -> OpportunityController@show
// Public too. {opportunity} + "Opportunity $opportunity" in the controller = route model binding
// (Laravel loads job 3 for us, or shows 404). whereNumber() only accepts digits, so a later fixed
// address like /jobs/create can never be mistaken for a job id.
// Drafts are only shown to their owner (checked inside the controller).
Route::get('/jobs/{opportunity}', [OpportunityController::class, 'show'])
    ->whereNumber('opportunity')
    ->name('jobs.show');
