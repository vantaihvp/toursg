<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TourController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication (Sanctum cookie/session based, first-party SPA)
|--------------------------------------------------------------------------
| The SPA first calls GET /sanctum/csrf-cookie (provided by Sanctum), then
| these endpoints. Protected routes use the `auth:sanctum` guard.
*/
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

/*
|--------------------------------------------------------------------------
| Tours
|--------------------------------------------------------------------------
| Reads are public; writes require an authenticated CMS user. Fine-grained
| rules are enforced by TourPolicy inside the controller.
*/
Route::get('tours', [TourController::class, 'index']);
Route::get('tours/{tour}', [TourController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('tours', [TourController::class, 'store']);
    Route::match(['put', 'patch'], 'tours/{tour}', [TourController::class, 'update']);
    Route::delete('tours/{tour}', [TourController::class, 'destroy']);
});
