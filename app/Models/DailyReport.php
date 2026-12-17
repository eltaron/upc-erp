<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Site daily report. */
class DailyReport extends Model
{
    use HasMeta;

    protected $table = 'daily_reports';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'workforce_breakdown' => 'array'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            $breakdown = array_filter((array) ($m->workforce_breakdown ?? []), fn ($v) => is_numeric($v) && (int) $v >= 0);
            if ($breakdown) {
                $m->workforce_breakdown = array_map('intval', $breakdown);
                $m->manpower = array_sum($m->workforce_breakdown);
            }
        });
    }

    public function engineer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'engineer_id');
    }
}
