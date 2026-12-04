<?php

use App\Http\Controllers\Api\ServiceController; // the API controller for services
use Illuminate\Support\Facades\Route;

// Laravel adds "/api" in front of everything in this file

// live search results: GET /api/services
Route::get('/services', [ServiceController::class, 'index'])->name('api.services.index');

// search suggestions: GET /api/services/suggestions?q=...
Route::get('/services/suggestions', [ServiceController::class, 'suggestions'])->name('api.services.suggestions');
