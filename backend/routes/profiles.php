<?php

use App\Support\Boot;
use Illuminate\Support\Facades\Route;

/*
| Personal landing pages (same design system, no company branding).
| Each profile is one view in resources/views/profiles/{slug}.blade.php
*/

Route::get('/eng-nour', fn() => view('profiles.nour', ['boot' => Boot::profile(withProjects: true)]))->name('profiles.nour');
