<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * MEP projects — single source for the website MEP page and the MEP profile (بورتفليو/mep-build).
 * Each project's MEP data lives in portfolio_projects.meta.mep (order, kicker, title?, about, tags, images, layout?).
 * Ongoing projects come first, then by mep.order. build-mep.js runs this command on every build.
 */
Artisan::command('mep:export', function () {
    $rows = \App\Models\PortfolioProject::published()->get()
        ->filter(fn ($p) => ! empty($p->meta['mep']))
        ->map(fn ($p) => [
            'slug' => $p->slug,
            'status' => $p->status,
            'title' => $p->meta['mep']['title'] ?? $p->getTranslations('title'),
            'location' => $p->getTranslations('location'),
        ] + $p->meta['mep'])
        ->sortBy(fn ($r) => [($r['status'] === 'ongoing' ? 0 : 1), $r['order'] ?? 99])
        ->values();
    $this->line(json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
})->purpose('Export MEP projects (shared by the website MEP page and the MEP profile) as JSON');

// Daily SaaS billing cycle: trial conversion, renewals, past-due marking
Schedule::job(new \App\Jobs\RunBillingCycle)->dailyAt('02:00')->withoutOverlapping();

// Sprint 11: release unpaid online booking holds
Schedule::call(fn () => \App\Models\Reservation::expireDueHolds())->hourly()->name('expire-booking-holds')->withoutOverlapping();
