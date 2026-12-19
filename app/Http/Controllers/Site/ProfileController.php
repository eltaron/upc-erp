<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\View\View;

/**
 * Sprint 19 — public engineer/company profile + printable CV.
 * Sprint 23 — themed (profile/tenant theme) and hidden (404) when the
 * owning tenant is suspended or has unpublished its public site.
 */
class ProfileController extends Controller
{
    private function resolve(string $slug): Profile
    {
        // Public by slug across tenants (a new customer's profile must
        // resolve on the main site, not only under its own tenant context).
        $profile = Profile::withoutTenantScope()->with('tenant')
            ->where('slug', $slug)->where('published', true)->firstOrFail();
        abort_if($profile->tenant && ! $profile->tenant->isSitePublished(), 404);

        return $profile;
    }

    public function show(string $slug): View
    {
        $profile = $this->resolve($slug);

        return view('profiles.public', [
            'profile' => $profile,
            'tenant' => $profile->tenant,
            'theme' => $profile->siteTheme(),
        ]);
    }

    public function cv(string $slug): View
    {
        return view('profiles.cv', ['profile' => $this->resolve($slug)]);
    }
}
