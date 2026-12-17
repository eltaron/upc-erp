<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/** Crew membership (one row per employee per crew). */
class CrewMember extends Model
{
    use HasMeta;

    protected $table = 'crew_members';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saving(function ($m) {
            $dupe = static::withoutTenantScope()
                ->where('crew_id', $m->crew_id)->where('employee_id', $m->employee_id)
                ->when($m->exists, fn ($q) => $q->whereKeyNot($m->id))->exists();
            if ($dupe) {
                throw ValidationException::withMessages(['employee_id' => tr('الموظف عضو بالفعل في هذا الفريق', 'Employee is already in this crew')]);
            }
        });
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
