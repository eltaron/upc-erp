<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/** Project shown on the public website (portfolio). */
class PortfolioProject extends Model
{
    use HasMeta, HasTranslations;

    protected $table = 'portfolio_projects';

    protected $guarded = ['id'];

    /** JSON {ar,en} columns — one column per field, no per-language duplication. */
    public array $translatable = ['title', 'location', 'client', 'scope', 'description'];

    protected function casts(): array
    {
        return ['featured' => 'boolean', 'published' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PortfolioImage::class)->orderBy('sort');
    }

    public function scopePublished($q)
    {
        return $q->where('published', true)->orderBy('sort');
    }

    public function scopeFeatured($q)
    {
        return $q->where('featured', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
