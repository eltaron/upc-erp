<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Request for information. */
class Rfi extends Model
{
    use HasMeta;

    protected $table = 'rfis';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'due_date' => 'date'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
