<?php

use App\Http\Controllers\Api\ServiceController; // the API controller for services
use Illuminate\Support\Facades\Route;

// Laravel adds "/api" in front of everything in this file

// live search results: GET /api/services
// The 'no.provider.browse' group was removed: Browse services search must work for Service Providers too,
// and this live search is what the Browse page calls, so it must not return 403 for them either.
Route::get('/services', [ServiceController::class, 'index'])->name('api.services.index');

// Suggestions (search hints) follow the same rule as the search above: open to everyone.
Route::get('/services/suggestions', [ServiceController::class, 'suggestions'])
    ->name('api.services.suggestions');
