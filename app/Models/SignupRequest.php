<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Public UPC-SaaS registration request awaiting platform approval.
 * Platform-level row (NOT tenant-scoped): tenant_id is the tenant created
 * on approval. The password is stored only as a hash.
 */
class SignupRequest extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['password'];

    public const STATUSES = ['pending', 'approved', 'rejected'];

    /** Role types a company can request seats for. */
    public const ROLE_TYPES = ['admin', 'manager', 'engineer', 'accountant', 'sales', 'hr', 'worker'];

    public const ROLE_LABELS = [
        'admin' => ['ar' => 'مدير النظام', 'en' => 'Administrator'],
        'manager' => ['ar' => 'مدير', 'en' => 'Manager'],
        'engineer' => ['ar' => 'مهندس', 'en' => 'Engineer'],
        'accountant' => ['ar' => 'محاسب', 'en' => 'Accountant'],
        'sales' => ['ar' => 'مبيعات', 'en' => 'Sales'],
        'hr' => ['ar' => 'موارد بشرية', 'en' => 'HR'],
        'worker' => ['ar' => 'عامل / فني', 'en' => 'Worker / Technician'],
    ];

    public const COMPANY_TYPES = [
        'general-contracting' => ['ar' => 'مقاولات عامة', 'en' => 'General contracting'],
        'mep' => ['ar' => 'أعمال كهروميكانيكية MEP', 'en' => 'MEP contracting'],
        'finishing' => ['ar' => 'تشطيبات وديكور', 'en' => 'Finishing & fit-out'],
        'infrastructure' => ['ar' => 'بنية تحتية وطرق', 'en' => 'Infrastructure & roads'],
        'real-estate-development' => ['ar' => 'تطوير عقاري', 'en' => 'Real-estate development'],
        'real-estate-brokerage' => ['ar' => 'وساطة وتسويق عقاري', 'en' => 'Real-estate brokerage'],
        'property-management' => ['ar' => 'إدارة أملاك', 'en' => 'Property management'],
        'engineering-consultancy' => ['ar' => 'استشارات هندسية', 'en' => 'Engineering consultancy'],
        'other' => ['ar' => 'أخرى', 'en' => 'Other'],
    ];

    public const SPECIALIZATIONS = [
        'مقاولات عامة', 'أعمال MEP', 'تكييف HVAC', 'كهرباء', 'سباكة', 'مكافحة حريق',
        'طاقة شمسية', 'تشطيبات', 'خرسانات وهياكل', 'طرق وبنية تحتية',
        'تطوير عقاري', 'تسويق عقاري', 'إدارة أملاك', 'صيانة وتشغيل',
    ];

    protected function casts(): array
    {
        return [
            'specializations' => 'array',
            'role_seats' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function totalSeats(): int
    {
        return (int) array_sum(array_map('intval', $this->role_seats ?? []));
    }
}
