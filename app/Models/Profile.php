<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Public engineer/company profile with CV sections (shareable slug). */
class Profile extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    public const TYPES = ['engineer', 'company'];

    protected function casts(): array
    {
        return ['skills' => 'array', 'experience' => 'array', 'projects' => 'array',
            'education' => 'array', 'certifications' => 'array', 'socials' => 'array',
            'published' => 'boolean'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function publicUrl(): string
    {
        return url('/profile/'.$this->slug);
    }
}
