<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/** Website portfolio category. */
class Category extends Model
{
    use HasMeta, HasTranslations;

    protected $table = 'categories';

    protected $guarded = ['id'];

    /** JSON {ar,en} columns — one column per field, no per-language duplication. */
    public array $translatable = ['name'];

    public function projects(): HasMany
    {
        return $this->hasMany(PortfolioProject::class);
    }
}
