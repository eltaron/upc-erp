<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Support / change request raised from the client portal. */
class ClientRequest extends Model
{
    use HasMeta;

    protected $table = 'client_requests';

    protected $guarded = ['id'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ClientRequestReply::class)->oldest();
    }
}
