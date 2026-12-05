<?php

use App\Http\Controllers\Api\ServiceController; // the API controller for services
use Illuminate\Support\Facades\Route;

// Laravel adds "/api" in front of everything in this file

// live search results: GET /api/services
Route::middleware('no.provider.browse')->group(function () {
    Route::get('/services', [ServiceController::class, 'index'])->name('api.services.index');

    // Suggestions also reveal listing and provider names, so keep them behind
    // the same provider browsing restriction as the full search endpoint.
    Route::get('/services/suggestions', [ServiceController::class, 'suggestions'])
        ->name('api.services.suggestions');
});
