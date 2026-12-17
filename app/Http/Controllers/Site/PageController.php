<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\PortfolioProject;
use App\Support\Boot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public website pages. Content is rendered by the design-system UI from UPC_BOOT data. */
class PageController extends Controller
{
    private const PAGES = ['home', 'about', 'services', 'mep', 'projects', 'credentials', 'clients', 'contact'];

    public function show(string $page = 'home'): View
    {
        abort_unless(in_array($page, self::PAGES, true), 404);

        return view("site.pages.$page", ['boot' => Boot::site()]);
    }

    public function project(PortfolioProject $project): View
    {
        abort_unless($project->published, 404);

        return view('site.pages.project', [
            'boot' => Boot::site(['id' => $project->slug]),
            'project' => $project,
        ]);
    }

    /** Legacy / UI links: /about.html, /project.html?id=slug, /index.html … */
    public function legacy(Request $request, string $page): RedirectResponse
    {
        return match (true) {
            $page === 'index' => redirect()->route('site.home'),
            $page === 'project' && $request->filled('id') => redirect()->route('site.project', $request->query('id'), 301),
            in_array($page, self::PAGES, true) => redirect()->to(route("site.$page").($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301),
            default => abort(404),
        };
    }
}
