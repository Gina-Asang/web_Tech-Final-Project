<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\IndividualProfileController;
use App\Http\Controllers\ReviewController; // saving reviews written on service pages
use App\Http\Controllers\IndividualDashboardController;
use App\Http\Controllers\ProviderDashboardController;
use App\Http\Controllers\BusinessDashboardController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\PortfolioFileController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ProviderProfileController;
use App\Http\Controllers\PlatformNotificationController;
use App\Http\Controllers\ServiceController; // the controller for service pages
use App\Http\Controllers\JobOpportunityController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\BusinessJobPostingController;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\JobApplicationDocumentController;
use App\Http\Controllers\RecruitmentController;
use App\Http\Controllers\PaymentDemoController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('landing');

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

// Individual Profile Routes

Route::middleware(['auth', 'account.type:individual'])->group(function () {
    Route::get('/profile', [IndividualProfileController::class, 'show'])
        ->name('profile.show');

    Route::get('/profile/edit', [IndividualProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::put('/profile', [IndividualProfileController::class, 'update'])
        ->name('profile.update');

    // Person 4: the individual dashboard and personal workspace.
    Route::get('/dashboard', [IndividualDashboardController::class, 'index'])
        ->name('dashboard');

    // Portfolio management is part of the provider workspace, not a customer feature.
    Route::middleware('offers.services')->group(function () {
        Route::resource('portfolio', PortfolioController::class)->except(['show']);
    });

    // Booking requests: customers create them; customers and providers manage their own.
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/services/{service}/request', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/services/{service}/request', [BookingController::class, 'store'])->name('bookings.store');
    Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.status');

    // Formal jobs are separate from services; the business-owned routes are below.
    Route::get('/opportunities', [JobOpportunityController::class, 'index'])->name('opportunities.index');
    Route::get('/opportunities/{jobPosting}', [JobOpportunityController::class, 'show'])
        ->whereNumber('jobPosting')->name('opportunities.show');
    Route::get('/opportunities/{jobPosting}/apply', [JobApplicationController::class, 'create'])
        ->whereNumber('jobPosting')->name('opportunities.apply');
    Route::post('/opportunities/{jobPosting}/apply', [JobApplicationController::class, 'store'])
        ->whereNumber('jobPosting')->name('opportunities.apply.store');
    Route::get('/my-applications', [JobApplicationController::class, 'index'])->name('applications.index');
    Route::get('/my-applications/{jobApplication}', [JobApplicationController::class, 'show'])
        ->whereNumber('jobApplication')->name('applications.show');
    // The demo is informational only and is available only after a customer's service is completed.
    Route::get('/bookings/{booking}/payment-demo', [PaymentDemoController::class, 'show'])
        ->whereNumber('booking')->name('bookings.payment-demo');
});

// Providers are individuals with service capabilities, so both checks are
// required: the account type establishes the base role and the capability
// middleware blocks ordinary customers from the provider workspace.
Route::middleware(['auth', 'account.type:individual', 'offers.services'])->group(function () {
    Route::get('/provider/dashboard', [ProviderDashboardController::class, 'index'])
        ->name('dashboard.provider');
});

// Organisations have a separate dashboard from individual customers/providers.
Route::middleware(['auth', 'account.type:business'])->group(function () {
    Route::get('/business/dashboard', [BusinessDashboardController::class, 'index'])
        ->name('dashboard.business');
    Route::get('/business/profile/edit', [BusinessProfileController::class, 'edit'])->name('business.profile.edit');
    Route::put('/business/profile', [BusinessProfileController::class, 'update'])->name('business.profile.update');

    Route::get('/business/jobs', [BusinessJobPostingController::class, 'index'])->name('business.jobs.index');
    Route::get('/business/jobs/create', [BusinessJobPostingController::class, 'create'])->name('business.jobs.create');
    Route::post('/business/jobs', [BusinessJobPostingController::class, 'store'])->name('business.jobs.store');
    Route::get('/business/jobs/{jobPosting}/edit', [BusinessJobPostingController::class, 'edit'])
        ->whereNumber('jobPosting')->name('business.jobs.edit');
    Route::put('/business/jobs/{jobPosting}', [BusinessJobPostingController::class, 'update'])
        ->whereNumber('jobPosting')->name('business.jobs.update');
    Route::patch('/business/jobs/{jobPosting}/status', [BusinessJobPostingController::class, 'updateStatus'])
        ->whereNumber('jobPosting')->name('business.jobs.status');
    Route::get('/business/jobs/{jobPosting}/applications', [BusinessJobPostingController::class, 'applications'])
        ->whereNumber('jobPosting')->name('business.jobs.applications');
    Route::get('/business/applications', [BusinessJobPostingController::class, 'allApplications'])
        ->name('business.applications.index');
    Route::get('/business/applications/{jobApplication}', [RecruitmentController::class, 'show'])
        ->whereNumber('jobApplication')->name('business.applications.show');
    Route::patch('/business/applications/{jobApplication}/stage', [RecruitmentController::class, 'updateStage'])
        ->whereNumber('jobApplication')->name('business.applications.stage');
    Route::post('/business/applications/{jobApplication}/notes', [RecruitmentController::class, 'addNote'])
        ->whereNumber('jobApplication')->name('business.applications.notes.store');
    Route::post('/business/applications/{jobApplication}/interview-invitation', [RecruitmentController::class, 'sendInterviewInvitation'])
        ->whereNumber('jobApplication')->name('business.applications.invitation.store');
    Route::patch('/business/jobs/{jobPosting}/applications/{jobApplication}/status', [BusinessJobPostingController::class, 'updateApplicationStatus'])
        ->whereNumber('jobPosting')->whereNumber('jobApplication')->name('business.applications.status');
});

// These routes are authenticated, then authorize access to the specific record in their controllers.
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [PlatformNotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [PlatformNotificationController::class, 'markRead'])->name('notifications.read');
    Route::patch('/notifications/read-all', [PlatformNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/bookings/{booking}/reference-image', [BookingController::class, 'referenceImage'])
        ->whereNumber('booking')->name('bookings.reference-image');
    Route::get('/job-applications/{jobApplication}/cv', [JobApplicationController::class, 'cv'])
        ->whereNumber('jobApplication')->name('job-applications.cv');
    Route::get('/job-applications/{jobApplication}/documents/{document}', [JobApplicationDocumentController::class, 'show'])
        ->whereNumber('jobApplication')->whereNumber('document')->name('job-applications.documents.show');
});

// Browse Services page
Route::get('/portfolio/{portfolio}/file', [PortfolioFileController::class, 'show'])
    ->whereNumber('portfolio')
    ->name('portfolio.file');

// Browse services is open to every logged-in or guest visitor, including Service Providers.
// The old ->middleware('no.provider.browse') line was removed here: it made Service Providers
// get a 403 error on this page, but the rule now is that every individual account can browse.
Route::get('/services', [ServiceController::class, 'index'])
    ->name('services.index');

// A public provider profile lets customers review professional details and
// work examples without exposing login credentials or private contact fields.
Route::get('/providers/{provider}', [ProviderProfileController::class, 'show'])
    ->whereNumber('provider')
    ->name('providers.show');

// ---------------------------------------------------------------------------
Route::middleware(['auth', 'account.type:individual'])->group(function () {
    // Every individual account can create and manage its own services.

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
