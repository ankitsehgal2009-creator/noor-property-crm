<?php

use App\Http\Controllers\Api\ExtensionController as Ext;
use Illuminate\Support\Facades\Route;

// NOOR Property Capture (Chrome extension). Bearer pcx_ tokens; no cookies.
Route::prefix('v1/ext')->middleware('throttle:60,1')->group(function () {
    Route::post('/login', [Ext::class, 'login'])->middleware('throttle:8,1');
    Route::post('/register', [Ext::class, 'register']);
    Route::middleware('ext')->group(function () {
        Route::get('/me', [Ext::class, 'me']);
        Route::get('/config', [Ext::class, 'config']);
        Route::post('/workspace', [Ext::class, 'workspace']);
        Route::post('/captures', [Ext::class, 'captures'])->middleware('throttle:30,1');
        Route::post('/logout', [Ext::class, 'logout']);
    });
});
