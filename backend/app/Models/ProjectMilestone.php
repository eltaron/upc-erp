<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/** Project milestone (shown in the client portal). */
class ProjectMilestone extends Model
{
    use HasMeta, HasTranslations;

    protected $table = 'project_milestones';

    protected $guarded = ['id'];

    /** JSON {ar,en} columns — one column per field, no per-language duplication. */
    public array $translatable = ['title'];

    protected function casts(): array
    {
        return ['date' => 'date', 'done' => 'boolean'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
