<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Saas\PlatformInsights;
use Illuminate\View\View;

/**
 * Sprint 24 — platform reports: revenue by month/market currency,
 * tenant growth by month, package distribution. Real data only.
 */
class ReportController extends Controller
{
    public function __invoke(): View
    {
        return view('platform.reports.index', PlatformInsights::reports());
    }
}
