<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Weekly timesheet. */
class Timesheet extends Model
{
    use HasMeta;

    protected $table = 'timesheets';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['week_start' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
