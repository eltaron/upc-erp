<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Employee. */
class Employee extends Model
{
    use HasMeta;

    protected $table = 'employees';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['hire_date' => 'date', 'iqama_expiry' => 'date', 'salary' => 'decimal:2', 'housing' => 'decimal:2', 'transport' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function gross(): float
    {
        return (float) $this->salary + (float) $this->housing + (float) $this->transport;
    }

    public function displayName(): string
    {
        return app()->getLocale() === 'en' && $this->name_en ? $this->name_en : $this->name;
    }
}
