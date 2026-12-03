<?php

use App\Http\Controllers\ServiceController; // the controller for service pages
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Browse Services page
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');

// ---------------------------------------------------------------------------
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

// Service details page, e.g. /services/5 (only numbers, so it never clashes with other /services/... URLs)
Route::get('/services/{id}', [ServiceController::class, 'show'])
    ->whereNumber('id')
    ->name('services.show');
