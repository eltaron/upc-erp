<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A tenant's subscription to a plan (billing gateway hooks come later). */
class Subscription extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'trial_ends_at' => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    protected static function booted(): void
    {
        // Every new subscription (provisioning, plan change, assignment)
        // gets its billing invoice automatically — draft during trial.
        static::created(function (Subscription $subscription) {
            if (\Illuminate\Support\Facades\Schema::hasTable('billing_invoices')) {
                \App\Saas\BillingService::invoiceForSubscription($subscription);
            }
        });
    }

    /** Trial/active (or past_due inside grace) and not past the paid period. */
    public function isUsable(): bool
    {
        if ($this->status === 'past_due') {
            $grace = $this->meta['grace_until'] ?? null;

            return $grace !== null && \Illuminate\Support\Carbon::parse($grace)->isFuture();
        }
        if (! in_array($this->status, ['trial', 'active'], true)) {
            return false;
        }
        if ($this->status === 'trial' && $this->trial_ends_at && $this->trial_ends_at->isPast()) {
            return false;
        }

        return ! $this->current_period_end || $this->current_period_end->isFuture();
    }
}
