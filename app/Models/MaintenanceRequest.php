<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * Owner maintenance request. SLA due time is derived from priority at
 * creation; status transitions are enforced and every change is written
 * to the maintenance_updates timeline.
 */
class MaintenanceRequest extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    public const CATEGORIES = ['plumbing', 'electrical', 'hvac', 'finishing', 'structure', 'general'];

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    public const STATUSES = ['open', 'assigned', 'in_progress', 'on_hold', 'resolved', 'closed', 'cancelled'];

    /** SLA hours by priority (config: saas.maintenance.sla_hours). */
    public const DEFAULT_SLA_HOURS = ['urgent' => 4, 'high' => 24, 'normal' => 72, 'low' => 168];

    private const TRANSITIONS = [
        'open' => ['open', 'assigned', 'in_progress', 'cancelled'],
        'assigned' => ['assigned', 'in_progress', 'on_hold', 'resolved', 'cancelled'],
        'in_progress' => ['in_progress', 'on_hold', 'resolved', 'cancelled'],
        'on_hold' => ['on_hold', 'in_progress', 'cancelled'],
        'resolved' => ['resolved', 'closed', 'in_progress'], // reopen allowed
        'closed' => ['closed'],
        'cancelled' => ['cancelled'],
    ];

    protected function casts(): array
    {
        return ['under_warranty' => 'boolean', 'sla_due_at' => 'datetime',
            'resolved_at' => 'datetime', 'closed_at' => 'datetime', 'cost' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::creating(function ($m) {
            $m->priority = in_array($m->priority, self::PRIORITIES, true) ? $m->priority : 'normal';
            $m->category = in_array($m->category, self::CATEGORIES, true) ? $m->category : 'general';
            $hours = config('saas.maintenance.sla_hours', self::DEFAULT_SLA_HOURS)[$m->priority]
                ?? self::DEFAULT_SLA_HOURS[$m->priority];
            $m->sla_due_at ??= now()->addHours((int) $hours);
            // Warranty coverage is decided server-side, never by the client.
            $warranty = Warranty::covering($m->unit_id, self::scopeFor($m->category));
            $m->warranty_id = $warranty?->id;
            $m->under_warranty = (bool) $warranty;
        });

        static::saving(function ($m) {
            if ($m->exists && $m->isDirty('status')) {
                $from = $m->getOriginal('status');
                if (! in_array($m->status, self::TRANSITIONS[$from] ?? [], true)) {
                    throw ValidationException::withMessages([
                        'status' => tr("لا يمكن نقل طلب الصيانة من $from إلى {$m->status}", "Cannot move maintenance request from $from to {$m->status}"),
                    ]);
                }
                if ($m->status === 'resolved' && ! $m->resolved_at) {
                    $m->resolved_at = now();
                }
                if ($m->status === 'closed' && ! $m->closed_at) {
                    $m->closed_at = now();
                }
            }
            if ($m->satisfaction_rating !== null && ($m->satisfaction_rating < 1 || $m->satisfaction_rating > 5)) {
                throw ValidationException::withMessages(['satisfaction_rating' => tr('التقييم من 1 إلى 5', 'Rating must be 1..5')]);
            }
        });

        static::created(fn ($m) => $m->logUpdate('system', null, $m->status,
            $m->under_warranty ? 'تم فتح الطلب (تحت الضمان)' : 'تم فتح الطلب'));
    }

    public static function scopeFor(string $category): string
    {
        return match ($category) {
            'plumbing', 'electrical', 'hvac' => 'mep',
            'structure' => 'structure',
            'finishing' => 'finishing',
            default => 'general',
        };
    }

    public function isSlaBreached(): bool
    {
        return $this->sla_due_at && ! in_array($this->status, ['resolved', 'closed', 'cancelled'], true)
            && $this->sla_due_at->isPast();
    }

    public function logUpdate(string $authorType, ?int $authorId, ?string $status, ?string $body, bool $visible = true): MaintenanceUpdate
    {
        return MaintenanceUpdate::create([
            'tenant_id' => $this->tenant_id, 'maintenance_request_id' => $this->id,
            'author_type' => $authorType, 'author_id' => $authorId,
            'status' => $status, 'body' => $body, 'visible_to_client' => $visible,
        ]);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(MaintenanceUpdate::class)->orderBy('id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function warranty(): BelongsTo
    {
        return $this->belongsTo(Warranty::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'technician_id');
    }
}
