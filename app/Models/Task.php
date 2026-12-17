<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Task. */
class Task extends Model
{
    use HasMeta;

    protected $table = 'tasks';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'completed_at' => 'datetime'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** Workforce assignee (engineer/worker/technician record). */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    protected static function booted(): void
    {
        static::saving(function ($m) {
            if ($m->status === 'done' && ! $m->completed_at) {
                $m->completed_at = now();
            }
            if ($m->status !== 'done') {
                $m->completed_at = null;
            }
        });
    }
}
