<?php

use App\Http\Controllers\ServiceController; // the controller for service pages
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Browse Services page
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');

// Service details page, e.g. /services/5 (only numbers, so it never clashes with other /services/... URLs)
Route::get('/services/{id}', [ServiceController::class, 'show'])
    ->whereNumber('id')
    ->name('services.show');
