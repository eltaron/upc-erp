<?php

use App\Http\Controllers\PwaController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

/*
| Stateless endpoints — registered WITHOUT the `web` middleware group (no session,
| no cookies, no CSRF): fetched by browsers, service workers and crawlers, so they
| must be identical for every visitor and safe to cache.
*/
Route::controller(PwaController::class)->group(function () {
    Route::get('/manifest.webmanifest', 'manifest')->name('pwa.manifest');
    Route::get('/sw.js', 'serviceWorker')->name('pwa.sw');
    Route::get('/offline', 'offline')->name('pwa.offline');
});

Route::controller(SeoController::class)->group(function () {
    Route::get('/robots.txt', 'robots')->name('seo.robots');
    Route::get('/sitemap.xml', 'sitemap')->name('seo.sitemap');
    Route::get('/llms.txt', 'llms')->name('seo.llms');
});
