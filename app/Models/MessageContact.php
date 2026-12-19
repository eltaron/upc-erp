<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A WhatsApp/Telegram reachable contact with opt-in state. */
class MessageContact extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    public const CHANNELS = ['whatsapp', 'telegram'];

    protected function casts(): array
    {
        return ['opted_in' => 'boolean', 'opted_in_at' => 'datetime', 'opted_out_at' => 'datetime'];
    }

    public function optOut(): void
    {
        $this->forceFill(['opted_in' => false, 'opted_out_at' => now()])->save();
    }

    public function optIn(): void
    {
        $this->forceFill(['opted_in' => true, 'opted_in_at' => now(), 'opted_out_at' => null])->save();
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(MessageDelivery::class, 'contact_id');
    }
}
