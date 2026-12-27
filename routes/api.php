<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\MomentController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\SlideController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\TourController;
use App\Http\Controllers\Api\TourImageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication (Sanctum cookie/session based, first-party SPA)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::match(['put', 'patch'], 'profile', [AuthController::class, 'updateProfile']);
    });
});

/*
|--------------------------------------------------------------------------
| Tours
|--------------------------------------------------------------------------
| Reads are public; writes and media uploads require an authenticated CMS
| user (rules enforced by TourPolicy).
*/
Route::get('tours', [TourController::class, 'index']);
Route::get('tours/slug/{slug}', [TourController::class, 'showBySlug']);
Route::get('tours/{tour}', [TourController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('tours', [TourController::class, 'store']);
    Route::match(['put', 'patch'], 'tours/{tour}', [TourController::class, 'update']);
    Route::delete('tours/{tour}', [TourController::class, 'destroy']);

    // Media: featured image + album + detail-row icons.
    Route::post('tours/{tour}/images', [TourImageController::class, 'store']);
    Route::post('tours/{tour}/icon', [TourImageController::class, 'uploadIcon']);
    Route::delete('tours/{tour}/featured-image', [TourImageController::class, 'destroyFeatured']);
    Route::delete('tours/{tour}/images/{image}', [TourImageController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Blog posts
|--------------------------------------------------------------------------
| Public reads show published posts; ?all=1 (authenticated) includes drafts.
*/
Route::get('posts', [PostController::class, 'index']);
Route::get('posts/slug/{slug}', [PostController::class, 'showBySlug']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('posts/{post}', [PostController::class, 'show']);
    Route::post('posts', [PostController::class, 'store']);
    Route::match(['put', 'patch'], 'posts/{post}', [PostController::class, 'update']);
    Route::delete('posts/{post}', [PostController::class, 'destroy']);
    Route::post('posts/{post}/image', [PostController::class, 'uploadImage']);
    Route::delete('posts/{post}/image', [PostController::class, 'destroyImage']);
});

/*
|--------------------------------------------------------------------------
| Moments (home-page scrapbook gallery)
|--------------------------------------------------------------------------
| Public reads return active moments; ?all=1 (authenticated) includes hidden.
| Writes require an authenticated CMS user (rules enforced by MomentPolicy).
*/
Route::get('moments', [MomentController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('moments', [MomentController::class, 'store']);
    Route::match(['put', 'patch'], 'moments/{moment}', [MomentController::class, 'update']);
    Route::delete('moments/{moment}', [MomentController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Hero slides (home-page slideshow)
|--------------------------------------------------------------------------
| Public reads return active slides; ?all=1 (authenticated) includes hidden.
| Writes require an authenticated CMS user (rules enforced by SlidePolicy).
*/
Route::get('slides', [SlideController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('slides', [SlideController::class, 'store']);
    Route::match(['put', 'patch'], 'slides/{slide}', [SlideController::class, 'update']);
    Route::delete('slides/{slide}', [SlideController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Bookings
|--------------------------------------------------------------------------
| Public create (fires confirmation + admin emails); CMS management guarded.
*/
Route::post('bookings', [BookingController::class, 'store']);
Route::get('bookings/ref/{reference}', [BookingController::class, 'showByReference']);

/*
|--------------------------------------------------------------------------
| Contact messages
|--------------------------------------------------------------------------
| Public create (contact form); CMS inbox guarded to content managers.
*/
Route::post('contacts', [ContactController::class, 'store']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('contacts', [ContactController::class, 'index']);
    Route::get('contacts/{contact}', [ContactController::class, 'show']);
    Route::match(['put', 'patch'], 'contacts/{contact}', [ContactController::class, 'update']);
    Route::delete('contacts/{contact}', [ContactController::class, 'destroy']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('bookings', [BookingController::class, 'index']);
    Route::get('bookings/{booking}', [BookingController::class, 'show']);
    Route::match(['put', 'patch'], 'bookings/{booking}', [BookingController::class, 'update']);
    Route::delete('bookings/{booking}', [BookingController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Settings
|--------------------------------------------------------------------------
*/
Route::get('settings/public', [SettingsController::class, 'publicSettings']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('settings', [SettingsController::class, 'index']);
    Route::match(['put', 'patch'], 'settings', [SettingsController::class, 'update']);
    Route::post('settings/test-email', [SettingsController::class, 'testEmail']);
    Route::post('settings/email-preview', [SettingsController::class, 'emailPreview']);
    Route::post('settings/clear-cache', [SettingsController::class, 'clearCache']);

    // CMS users (admin only)
    Route::get('users', [UserController::class, 'index']);
    Route::post('users', [UserController::class, 'store']);
    Route::match(['put', 'patch'], 'users/{user}', [UserController::class, 'update']);
    Route::delete('users/{user}', [UserController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Reports
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::get('reports/tours', [ReportController::class, 'tours']);
});
