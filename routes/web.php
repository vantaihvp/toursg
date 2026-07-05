<?php

use Illuminate\Support\Facades\Route;

// Serve the Vue SPA for every non-API route; Vue Router handles the rest.
Route::view('/{any}', 'app')->where('any', '^(?!api).*$');
