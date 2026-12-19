<?php

namespace App\Saas;

use App\Models\SignupRequest;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Sprint 22 — company type + specializations editing, shared by the
 * tenant admin (own tenant, ERP billing page) and the platform admin
 * (any tenant). Engineer accounts skip company fields entirely.
 */
class CompanyProfile
{
    /**
     * Validate + normalize the company-profile payload for a tenant.
     *
     * @return array{company_type: ?string, specializations: ?array}
     *
     * @throws ValidationException
     */
    public static function validated(Request $request, Tenant $tenant): array
    {
        if ($tenant->isEngineerAccount()) {
            throw ValidationException::withMessages([
                'company_type' => tr(
                    'حساب المهندس لا يحتاج بيانات شركة؛ عدّل بروفايلك العام بدلاً من ذلك.',
                    'Engineer accounts have no company fields; edit your public profile instead.'
                ),
            ]);
        }

        $data = $request->validate([
            'company_type' => ['required', Rule::in(array_keys(SignupRequest::COMPANY_TYPES))],
            'specializations' => ['nullable', 'array', 'max:20'],
            'specializations.*' => ['string', 'max:80'],
            'specializations_other' => ['nullable', 'string', 'max:500'],
        ]);

        $specializations = array_map('trim', $data['specializations'] ?? []);
        if (! empty($data['specializations_other'])) {
            // Free tags, comma-separated (Latin or Arabic comma).
            foreach (preg_split('/[,،]+/u', $data['specializations_other']) as $tag) {
                $specializations[] = trim($tag);
            }
        }
        $specializations = array_values(array_unique(array_filter(
            $specializations, fn ($tag) => $tag !== '' && mb_strlen($tag) <= 80
        )));

        if (count($specializations) > 20) {
            throw ValidationException::withMessages([
                'specializations' => tr('الحد الأقصى 20 تخصصاً.', 'At most 20 specializations are allowed.'),
            ]);
        }

        return [
            'company_type' => $data['company_type'],
            'specializations' => $specializations ?: null,
        ];
    }

    /** Seat-allocation payload validation shared by both admin surfaces. */
    public static function validatedSeats(Request $request): array
    {
        $data = $request->validate([
            'role_seats' => ['required', 'array'],
            'role_seats.*' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);

        return $data['role_seats'];
    }
}
