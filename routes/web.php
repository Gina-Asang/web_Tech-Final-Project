<?php

use App\Http\Controllers\ServiceController; // the controller for service pages
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Browse Services page
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
