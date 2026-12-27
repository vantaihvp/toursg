<?php

use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

// Real XML sitemap (must be declared before the SPA catch-all).
Route::get('/sitemap.xml', SitemapController::class);

// robots.txt with an absolute Sitemap URL.
Route::get('/robots.txt', function () {
    $lines = [
        'User-agent: *',
        'Disallow: /admin',
        'Disallow: /login',
        'Allow: /',
        '',
        'Sitemap: '.url('/sitemap.xml'),
        '',
    ];

    return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain']);
});

// Serve the Vue SPA (with server-rendered SEO meta) for every non-API route;
// Vue Router handles client-side navigation.
Route::get('/{any}', SpaController::class)->where('any', '^(?!api|sitemap\.xml|robots\.txt).*$');
