<?php

use Illuminate\Support\Facades\Route;

// Test routes for error monitoring (only in non-production)
if (app()->environment('local', 'testing')) {
    Route::get('/test-404', function () {
        abort(404, 'Test 404 error');
    });

    Route::get('/test-500', function () {
        abort(500, 'Test 500 error');
    });

    Route::get('/test-419', function () {
        abort(419, 'Test 419 CSRF error');
    });

    Route::get('/test-403', function () {
        abort(403, 'Test 403 forbidden error');
    });
}
