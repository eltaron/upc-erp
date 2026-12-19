<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Sales opportunity in the pipeline. */
class Deal extends Model
{
    use HasMeta;

    protected $table = 'deals';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['close_date' => 'date', 'value' => 'decimal:2'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function crmCompany(): BelongsTo
    {
        return $this->belongsTo(CrmCompany::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(CrmLead::class, 'crm_lead_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function stageHistory(): HasMany
    {
        return $this->hasMany(DealStageHistory::class)->oldest();
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    protected static function booted(): void
    {
        static::created(fn ($m) => $m->recordStage(null, $m->stage ?: 'lead'));
        static::updated(function ($m) {
            if ($m->wasChanged('stage')) {
                $m->recordStage($m->getOriginal('stage'), $m->stage);
                $m->forceFill(['probability' => self::STAGES[$m->stage] ?? $m->probability])->saveQuietly();
            }
        });
    }

    public function recordStage(?string $from, string $to, ?string $note = null): void
    {
        DealStageHistory::create([
            'tenant_id' => $this->tenant_id,
            'deal_id' => $this->id,
            'from_stage' => $from,
            'to_stage' => $to,
            'user_id' => auth('web')->id(),
            'note' => $note,
        ]);
    }

    public const STAGES = ['lead' => 10, 'qualified' => 25, 'proposal' => 40, 'negotiation' => 70, 'won' => 100, 'lost' => 0];

    public function scopeOpen($q)
    {
        return $q->whereNotIn('stage', ['won', 'lost']);
    }
}
