<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/** Certificate / official registration (website + ERP). */
class Certificate extends Model
{
    use HasMeta, HasTranslations;

    protected $table = 'certificates';

    protected $guarded = ['id'];

    /** JSON {ar,en} columns — one column per field, no per-language duplication. */
    public array $translatable = ['title', 'issuer'];

    protected function casts(): array
    {
        return ['expires_at' => 'date'];
    }
}
