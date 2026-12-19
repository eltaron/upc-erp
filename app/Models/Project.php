<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/** Operational (ERP) project / job. Visible to its client in the portal. */
class Project extends Model
{
    use HasMeta, HasTranslations;

    protected $table = 'projects';

    protected $guarded = ['id'];

    /** JSON {ar,en} columns — one column per field, no per-language duplication. */
    public array $translatable = ['title', 'location', 'scope'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'contract_value' => 'decimal:2', 'cost' => 'decimal:2'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function engineer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'engineer_id');
    }

    public function portfolioProject(): BelongsTo
    {
        return $this->belongsTo(PortfolioProject::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class)->orderBy('sort');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ProjectUpdate::class)->latest('date');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(DailyReport::class);
    }

    public function rfis(): HasMany
    {
        return $this->hasMany(Rfi::class);
    }

    public function submittals(): HasMany
    {
        return $this->hasMany(Submittal::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(ClientRequest::class);
    }

    public function boqItems(): HasMany
    {
        return $this->hasMany(BoqItem::class)->orderBy('sort');
    }

    public function variationOrders(): HasMany
    {
        return $this->hasMany(VariationOrder::class);
    }

    public function subcontractAgreements(): HasMany
    {
        return $this->hasMany(SubcontractAgreement::class);
    }

    public function progressCertificates(): HasMany
    {
        return $this->hasMany(ProgressCertificate::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function scopeActive($q)
    {
        return $q->where('status', 'active');
    }

    public function margin(): float
    {
        return (float) $this->contract_value - (float) $this->cost;
    }
}
