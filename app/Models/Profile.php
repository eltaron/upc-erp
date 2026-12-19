<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use App\Saas\SiteTheme;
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

    /** Owning tenant (company type / specializations for public display). */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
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

    /** Theme for the public profile page (own → tenant → type default). */
    public function siteTheme(): string
    {
        return SiteTheme::normalize(
            $this->theme ?: $this->tenant?->theme,
            $this->type === 'engineer' ? 'engineer' : $this->tenant?->account_type,
        );
    }
}
