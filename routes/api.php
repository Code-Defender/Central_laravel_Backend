<?php

use App\Http\Controllers\Api\HealthCheckController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (prefix /api)
|--------------------------------------------------------------------------
| Every route here answers in JSON (ForceJsonResponse) using the ApiResponse envelope
| and is rate limited by the `api` limiter (AppServiceProvider).
*/

// Unversioned liveness check.
Route::get('/health', HealthCheckController::class)->name('api.health');

// Versioned API for the web frontend and the iTrucker app.
Route::prefix('v1')->name('api.v1.')->group(base_path('routes/api/v1.php'));
