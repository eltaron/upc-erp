<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/** Company service (website). */
class Service extends Model
{
    use HasMeta, HasTranslations;

    protected $table = 'services';

    protected $guarded = ['id'];

    /** JSON {ar,en} columns — one column per field, no per-language duplication. */
    public array $translatable = ['title', 'text', 'items'];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }
}
