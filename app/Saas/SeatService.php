<?php

namespace App\Saas;

use App\Models\Role;
use App\Models\SignupRequest;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;

/**
 * Sprint 22 — role seats (tenants.role_seats) as an enforceable entitlement.
 *
 * A company chooses seats per role type at signup (admin / manager /
 * engineer / accountant / sales / hr / worker). Creating an ERP user (or
 * moving one to another role) consumes a seat of that role's type; when
 * the type is full the create is refused with a clear AR/EN error.
 *
 * Rules:
 *  - Engineer accounts are single-user: exactly one admin seat, always.
 *  - Tenants without role_seats (legacy / platform-provisioned, e.g. UPC
 *    itself) are unrestricted by seats — the plan user quota still applies.
 *  - The tenant admin seat includes the tenant administrator provisioned
 *    at approval (role slug "admin").
 *  - ERP role slug → seat type is identity for the seven types; the CMS
 *    "editor" role and any custom role count against "manager" seats, so
 *    a custom role can never bypass the seat budget.
 */
class SeatService
{
    public const TYPES = SignupRequest::ROLE_TYPES;

    /** ERP role slugs that are not seat types themselves. */
    private const ROLE_ALIASES = ['editor' => 'manager'];

    public static function seatTypeForRoleSlug(?string $slug): string
    {
        if ($slug && in_array($slug, self::TYPES, true)) {
            return $slug;
        }

        return self::ROLE_ALIASES[$slug] ?? 'manager';
    }

    public static function label(string $type): string
    {
        $label = SignupRequest::ROLE_LABELS[$type] ?? ['ar' => $type, 'en' => $type];

        return tr($label['ar'], $label['en']);
    }

    /**
     * Allowed seats per type, or null when seats are unrestricted
     * (legacy tenant with no role_seats recorded).
     *
     * @return array<string, int>|null
     */
    public static function allowed(Tenant $tenant): ?array
    {
        if ($tenant->account_type === 'engineer') {
            return self::normalize(['admin' => 1]);
        }
        if (empty($tenant->role_seats) || ! is_array($tenant->role_seats)) {
            return null;
        }

        return self::normalize($tenant->role_seats);
    }

    /** @return array<string, int> every type present, ints >= 0 */
    public static function normalize(array $seats): array
    {
        $out = [];
        foreach (self::TYPES as $type) {
            $out[$type] = max(0, (int) ($seats[$type] ?? 0));
        }

        return $out;
    }

    /** @return array<string, int> current users per seat type */
    public static function usage(Tenant $tenant): array
    {
        $usage = self::normalize([]);
        $slugs = User::withoutTenantScope()
            ->where('users.tenant_id', $tenant->id)
            ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
            ->pluck('roles.slug');
        foreach ($slugs as $slug) {
            $usage[self::seatTypeForRoleSlug($slug)]++;
        }

        return $usage;
    }

    /**
     * Usage vs allowed rows for UI/API display.
     *
     * @return array{restricted: bool, total_used: int, total_allowed: ?int,
     *               rows: array<string, array{type: string, label: string, used: int, allowed: ?int, full: bool}>}
     */
    public static function summary(Tenant $tenant): array
    {
        $allowed = self::allowed($tenant);
        $usage = self::usage($tenant);
        $rows = [];
        foreach (self::TYPES as $type) {
            $rows[$type] = [
                'type' => $type,
                'label' => self::label($type),
                'used' => $usage[$type],
                'allowed' => $allowed[$type] ?? null,
                'full' => $allowed !== null && $usage[$type] >= $allowed[$type],
            ];
        }

        return [
            'restricted' => $allowed !== null,
            'total_used' => array_sum($usage),
            'total_allowed' => $allowed === null ? null : array_sum($allowed),
            'rows' => $rows,
        ];
    }

    /**
     * Refuse (403, AR/EN) when adding one user of $seatType would exceed
     * the tenant's seats for that type. $excludingUserId lets a role
     * change ignore the user being moved when they already hold a seat
     * of the target type.
     */
    public static function guard(Tenant $tenant, string $seatType, ?int $excludingUserId = null): void
    {
        $allowed = self::allowed($tenant);
        if ($allowed === null) {
            return;
        }
        $used = self::usage($tenant)[$seatType] ?? 0;
        if ($excludingUserId) {
            $existing = User::withoutTenantScope()->with('role')->find($excludingUserId);
            if ($existing && (int) $existing->tenant_id === (int) $tenant->id
                && self::seatTypeForRoleSlug($existing->role?->slug) === $seatType) {
                $used--;
            }
        }
        if ($used < ($allowed[$seatType] ?? 0)) {
            return;
        }

        $label = self::label($seatType);
        $limit = $allowed[$seatType] ?? 0;
        throw new HttpResponseException(response()->json([
            'message' => tr(
                "اكتملت مقاعد دور «{$label}» ({$used}/{$limit}). عدّل توزيع المقاعد من صفحة الاشتراك أو رقِّ الباقة لإضافة مستخدم آخر من هذا الدور.",
                "Seats for the “{$label}” role are full ({$used}/{$limit}). Adjust the seat allocation on the billing page or upgrade the package to add another user of this role."
            ),
            'seats' => ['type' => $seatType, 'allowed' => $limit, 'used' => $used],
        ], 403));
    }

    /**
     * Validate a proposed seat allocation and return it normalized.
     *
     * @param  bool  $enforcePlanLimit  tenant admins may not allocate more
     *                                  seats in total than the plan's user
     *                                  limit (platform admins may, the plan
     *                                  quota still gates actual creation)
     *
     * @throws ValidationException
     */
    public static function validateAllocation(Tenant $tenant, array $seats, bool $enforcePlanLimit): array
    {
        if ($tenant->account_type === 'engineer') {
            return self::normalize(['admin' => 1]);
        }

        $normalized = self::normalize($seats);
        $errors = [];

        if ($normalized['admin'] < 1) {
            $errors['role_seats.admin'] = tr(
                'لابد من مقعد مدير نظام واحد على الأقل.',
                'At least one administrator seat is required.'
            );
        }

        $usage = self::usage($tenant);
        foreach (self::TYPES as $type) {
            if ($normalized[$type] < $usage[$type]) {
                $errors['role_seats.'.$type] = tr(
                    'لا يمكن تقليل مقاعد «'.self::label($type)."» إلى {$normalized[$type]} ويوجد حالياً {$usage[$type]} مستخدم من هذا الدور. احذف أو انقل مستخدمين أولاً.",
                    'Cannot reduce “'.self::label($type)."” seats to {$normalized[$type]} while {$usage[$type]} user(s) of this role exist. Remove or move users first."
                );
            }
        }

        if ($enforcePlanLimit) {
            $limit = QuotaService::limitFor($tenant, 'users');
            $total = array_sum($normalized);
            if ($limit !== null && $total > $limit) {
                $errors['role_seats'] = tr(
                    "مجموع المقاعد ({$total}) يتجاوز حد مستخدمي الباقة الحالية ({$limit}). قلّل المقاعد أو رقِّ الباقة.",
                    "Total seats ({$total}) exceed the current package user limit ({$limit}). Reduce seats or upgrade the package."
                );
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $normalized;
    }

    /** Resolve the seat type a user-create/update payload asks for. */
    public static function seatTypeForPayload(Tenant $tenant, array $input, ?User $existing = null): string
    {
        $slug = $input['role'] ?? null;
        if (! $slug && ! empty($input['role_id'])) {
            $slug = Role::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->whereKey($input['role_id'])
                ->value('slug');
        }
        if (! $slug && $existing) {
            $slug = $existing->role?->slug;
        }

        return self::seatTypeForRoleSlug(is_string($slug) ? $slug : null);
    }
}
