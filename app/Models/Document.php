<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Project / company document. `shared` = visible in the portal. */
class Document extends Model
{
    use HasMeta;

    protected $table = 'documents';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['shared' => 'boolean', 'shared_all' => 'boolean', 'date' => 'date'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function scopeShared($q)
    {
        return $q->where('shared', true);
    }
}
