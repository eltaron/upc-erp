<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/** Fleet item — one table for ERP tracking and the public equipment list. */
class Equipment extends Model
{
    use HasMeta, HasTranslations;

    protected $table = 'equipment';

    protected $guarded = ['id'];

    /** JSON {ar,en} columns — one column per field, no per-language duplication. */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return ['next_service' => 'date', 'show_on_website' => 'boolean'];
    }

    protected $attributes = ['asset_type' => 'equipment'];

    public function custodyRecords(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CustodyRecord::class);
    }

    public function scopeOnWebsite($q)
    {
        return $q->where('show_on_website', true)->orderBy('sort');
    }
}
