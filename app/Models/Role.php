<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/** Staff role with the list of ERP modules it can access. */
class Role extends Model
{
    use HasMeta, HasTranslations;

    protected $table = 'roles';

    protected $guarded = ['id'];

    /** JSON {ar,en} columns — one column per field, no per-language duplication. */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return ['modules' => 'array'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Can this role open the given ERP module? ('*' = all, 'crm' grants 'crm-leads', …) */
    public function allows(string $module): bool
    {
        $m = $this->modules ?? [];
        if (in_array('*', $m, true) || in_array($module, $m, true)) {
            return true;
        }
        foreach ($m as $grant) {
            if (str_starts_with($module, $grant.'-')) {
                return true;
            }
        }

        return false;
    }
}
