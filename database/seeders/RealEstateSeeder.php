<?php

namespace Database\Seeders;

use App\Models\Broker;
use App\Models\Client;
use App\Models\Development;
use App\Models\InstallmentPayment;
use App\Models\Lease;
use App\Models\Reservation;
use App\Models\SaleContract;
use App\Models\Tenant;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Sprint 4 demo data for tenant #1: one development, 8 units in mixed
 * statuses, an active reservation, a sale with a 12-installment schedule
 * (2 paid, 1 overdue), a broker + auto commission, and an active lease.
 * Idempotent and additive — existing seed data/counts untouched.
 */
class RealEstateSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', config('saas.default_tenant', 'upc'))->first();
        if (! $tenant) {
            return;
        }
        $tid = $tenant->id;
        $buyer = Client::withoutTenantScope()->where('email', 'client@bunat.sa')->first()
            ?? Client::withoutTenantScope()->orderBy('id')->first();
        if (! $buyer) {
            return;
        }

        $development = Development::withoutTenantScope()->updateOrCreate(
            ['tenant_id' => $tid, 'code' => 'DEV-PALM'],
            ['name' => 'Palm Heights Residences', 'name_ar' => 'أبراج النخيل السكنية',
                'location' => 'Al Khobar — Corniche', 'type' => 'residential',
                'status' => 'selling', 'handover_date' => now()->addMonths(8)->toDateString(),
                'description' => 'Demo development seeded by the real-estate module.']
        );

        $broker = Broker::withoutTenantScope()->updateOrCreate(
            ['tenant_id' => $tid, 'email' => 'broker@demo.example'],
            ['name' => 'Demo Broker', 'company' => 'Demo Realty', 'phone' => '+966500000000',
                'commission_type' => 'percent', 'commission_percent' => 2.5, 'status' => 'active']
        );

        // 8 units; status is only set on creation (flows flip it afterwards)
        $units = [];
        foreach ([
            ['A-101', 'apartment', 1, 145, 3, 2, 850000],
            ['A-102', 'apartment', 1, 120, 2, 2, 720000],
            ['A-201', 'apartment', 2, 165, 4, 3, 980000],
            ['A-202', 'apartment', 2, 110, 2, 1, 640000],
            ['B-01', 'villa', 0, 380, 5, 4, 2400000],
            ['S-01', 'shop', 0, 85, 0, 1, 1100000],
            ['O-301', 'office', 3, 95, 0, 1, 780000],
            ['L-01', 'land', 0, 600, 0, 0, 1500000],
        ] as [$code, $type, $floor, $area, $rooms, $baths, $price]) {
            $unit = Unit::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $tid, 'code' => $code],
                ['development_id' => $development->id, 'type' => $type, 'floor' => $floor,
                    'area_sqm' => $area, 'rooms' => $rooms, 'bathrooms' => $baths,
                    'price' => $price, 'currency' => 'SAR', 'status' => 'available']
            );
            if ($unit->development_id !== $development->id) {
                $unit->forceFill(['development_id' => $development->id])->saveQuietly();
            }
            $units[$code] = $unit;
        }
        // One blocked unit for the mixed-status demo (only from available)
        if ($units['L-01']->status === 'available') {
            $units['L-01']->flipTo('blocked');
        }

        // Active reservation on A-102 (flips it to reserved)
        Reservation::withoutTenantScope()->firstOrCreate(
            ['tenant_id' => $tid, 'number' => 'RES-DEMO-1'],
            ['unit_id' => $units['A-102']->id, 'client_id' => $buyer->id, 'broker_id' => $broker->id,
                'fee' => 10000, 'currency' => 'SAR', 'status' => 'active',
                'reserved_at' => now()->subDays(3)->toDateString(),
                'expires_at' => now()->addDays(11)->toDateString()]
        );

        // Sale on A-101: 850k, 170k down, 12 monthly installments from 3 months ago
        $sale = SaleContract::withoutTenantScope()->firstOrCreate(
            ['tenant_id' => $tid, 'number' => 'SALE-DEMO-1'],
            ['unit_id' => $units['A-101']->id, 'client_id' => $buyer->id, 'broker_id' => $broker->id,
                'total_price' => 850000, 'down_payment' => 170000, 'currency' => 'SAR',
                'contract_date' => now()->subMonths(4)->toDateString(), 'status' => 'active',
                'installments_count' => 12, 'installment_frequency' => 'monthly',
                'first_due_date' => now()->subMonths(3)->toDateString()]
        );
        // Two installments paid (third is overdue) — allocation is automatic
        $installment = floor((850000 - 170000) / 12 * 100) / 100; // matches schedule base amount
        foreach ([1, 2] as $i) {
            InstallmentPayment::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $tid, 'reference' => "DEMO-INST-$i"],
                ['sale_contract_id' => $sale->id, 'client_id' => $buyer->id,
                    'amount' => $installment, 'method' => 'transfer',
                    'paid_at' => now()->subMonths(4 - $i)->toDateString()]
            );
        }

        // Active lease on the office unit (flips it to rented)
        Lease::withoutTenantScope()->firstOrCreate(
            ['tenant_id' => $tid, 'number' => 'LEASE-DEMO-1'],
            ['unit_id' => $units['O-301']->id, 'client_id' => $buyer->id,
                'start_date' => now()->subMonths(2)->toDateString(),
                'end_date' => now()->addMonths(10)->toDateString(),
                'rent_amount' => 6500, 'frequency' => 'monthly', 'deposit' => 13000,
                'currency' => 'SAR', 'status' => 'active']
        );
    }
}
