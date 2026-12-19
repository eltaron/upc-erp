<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Saas\PlatformInsights;
use Illuminate\View\View;

/**
 * Sprint 24 — platform control center: signup queue, tenants by type,
 * MRR/revenue/outstanding, trials ending, usage, recent activity.
 * All aggregates live in PlatformInsights (real data only).
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('platform.dashboard', PlatformInsights::dashboard());
    }
}
