<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Message in a client request conversation. */
class ClientRequestReply extends Model
{
    use HasMeta;

    protected $table = 'client_request_replies';

    protected $guarded = ['id'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(ClientRequest::class, 'client_request_id');
    }
}
