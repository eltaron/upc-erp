<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\View\View;

/** Sprint 19 — public engineer/company profile + printable CV. */
class ProfileController extends Controller
{
    public function show(string $slug): View
    {
        $profile = Profile::query()->where('slug', $slug)->where('published', true)->firstOrFail();

        return view('profiles.public', ['profile' => $profile]);
    }

    public function cv(string $slug): View
    {
        $profile = Profile::query()->where('slug', $slug)->where('published', true)->firstOrFail();

        return view('profiles.cv', ['profile' => $profile]);
    }
}
