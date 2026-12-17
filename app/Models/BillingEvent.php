<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
/** Raw payment-gateway webhook event, stored idempotently by provider+event_id. */
class BillingEvent extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['payload' => 'array', 'signature_valid' => 'boolean', 'processed_at' => 'datetime']; }
}
