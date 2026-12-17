<?php

use App\Http\Controllers\Site\InquiryController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\UnitBookingController;
use Illuminate\Support\Facades\Route;

/* Public website — names: site.* (matching config('upc.site_nav')) */
Route::name('site.')->controller(PageController::class)->group(function () {
    Route::get('/', 'show')->name('home');
    foreach (['about', 'services', 'mep', 'projects', 'credentials', 'clients', 'contact'] as $page) {
        Route::get("/$page", 'show')->defaults('page', $page)->name($page);
    }
    Route::get('/projects/{project:slug}', 'project')->name('project');

    // /about.html, /project.html?id=…, /index.html → canonical URLs
    Route::get('/{page}.html', 'legacy')->where('page', '[a-z\-]+')->name('legacy');
});

// The contact form posts here through UPC.store.insert('inquiries', …)
Route::post('/site-api/inquiries', [InquiryController::class, 'store'])->middleware('throttle:5,1')->name('site.inquiries');

// Sprint 11: online unit booking (tenant site)
Route::controller(UnitBookingController::class)->group(function () {
    Route::get('/units', 'index')->name('site.units.index');
    Route::get('/units/plan-data', 'planData')->name('site.units.plan-data');
    Route::get('/units/{unit}', 'show')->name('site.units.show');
    Route::post('/units/{unit}/reserve', 'reserve')->middleware('throttle:10,1')->name('site.units.reserve');
});

// Sprint 19: public profiles/CV + service packages
Route::controller(\App\Http\Controllers\Site\ProfileController::class)->group(function () {
    Route::get('/profile/{slug}', 'show')->name('profiles.show');
    Route::get('/profile/{slug}/cv', 'cv')->name('profiles.cv');
});
Route::controller(\App\Http\Controllers\Site\PackageController::class)->group(function () {
    Route::get('/packages', 'index')->name('site.packages.index');
    Route::post('/packages/{package}/order', 'order')->middleware('throttle:10,1')->name('site.packages.order');
});
