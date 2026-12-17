<?php

use App\Http\Controllers\Site\InquiryController;
use App\Http\Controllers\Site\PageController;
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
