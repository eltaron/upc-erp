<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Contract;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\BoqItem;
use App\Models\ProgressCertificate;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\StockMovement;
use App\Models\SubcontractAgreement;
use App\Models\Subcontractor;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\VariationOrder;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

/**
 * Sprint 3 demo data for tenant #1: BOQ, variations, subcontractor +
 * agreement, progress certificate, warehouse + stock, and documents with
 * line items. Idempotent (natural-key updateOrCreate / firstOrCreate) and
 * additive — existing seed data and counts are untouched. Runs after
 * SaasSeeder so tenant #1 exists; no-op when there is no project yet.
 */
class ContractingFinanceSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', config('saas.default_tenant', 'upc'))->first();
        $project = Project::withoutTenantScope()->orderBy('id')->first();
        if (! $tenant || ! $project) {
            return;
        }
        $tid = $tenant->id;
        $contract = Contract::withoutTenantScope()->where('project_id', $project->id)->orderBy('id')->first()
            ?? Contract::withoutTenantScope()->orderBy('id')->first();
        $client = Client::withoutTenantScope()->orderBy('id')->first();
        $supplier = Supplier::withoutTenantScope()->orderBy('id')->first();
        $item = InventoryItem::withoutTenantScope()->orderBy('id')->first();

        // ── Warehouse + assign first inventory item ──
        $warehouse = Warehouse::withoutTenantScope()->updateOrCreate(
            ['tenant_id' => $tid, 'code' => 'WH-MAIN'],
            ['name' => 'Main Warehouse — Al Khobar', 'location' => 'Al Khobar', 'status' => 'active']
        );
        if ($item && ! $item->warehouse_id) {
            $item->forceFill(['warehouse_id' => $warehouse->id, 'tenant_id' => $item->tenant_id ?? $tid])->saveQuietly();
        }

        // ── BOQ ──
        foreach ([
            ['01.01', 'Earthworks', 'Excavation and backfilling', 'm3', 1200, 45],
            ['02.01', 'Concrete', 'Reinforced concrete C35 for foundations', 'm3', 850, 620],
            ['03.01', 'MEP', 'HVAC ductwork supply and installation', 'm2', 2400, 180],
        ] as $i => [$code, $section, $desc, $unit, $qty, $rate]) {
            BoqItem::withoutTenantScope()->updateOrCreate(
                ['tenant_id' => $tid, 'project_id' => $project->id, 'code' => $code],
                ['contract_id' => $contract?->id, 'section' => $section, 'description' => $desc,
                    'unit' => $unit, 'qty' => $qty, 'rate' => $rate, 'sort' => $i]
            );
        }

        // ── Variations (one approved — feeds revised contract value) ──
        VariationOrder::withoutTenantScope()->updateOrCreate(
            ['tenant_id' => $tid, 'number' => 'VO-001'],
            ['project_id' => $project->id, 'contract_id' => $contract?->id,
                'title' => 'Additional HVAC capacity — level 3', 'amount' => 185000, 'status' => 'approved']
        );
        VariationOrder::withoutTenantScope()->updateOrCreate(
            ['tenant_id' => $tid, 'number' => 'VO-002'],
            ['project_id' => $project->id, 'contract_id' => $contract?->id,
                'title' => 'Omit external shading fins', 'amount' => -42000, 'status' => 'submitted']
        );

        // ── Subcontractor + agreement ──
        $sub = Subcontractor::withoutTenantScope()->updateOrCreate(
            ['tenant_id' => $tid, 'name' => 'Gulf MEP Contracting Co.'],
            ['trade' => 'MEP', 'contact_person' => 'Operations Manager', 'status' => 'active', 'rating' => 4]
        );
        $agreement = SubcontractAgreement::withoutTenantScope()->updateOrCreate(
            ['tenant_id' => $tid, 'number' => 'SC-001'],
            ['project_id' => $project->id, 'subcontractor_id' => $sub->id, 'contract_id' => $contract?->id,
                'title' => 'HVAC works package', 'value' => 950000, 'retention_percent' => 10, 'status' => 'active']
        );

        // ── Progress certificate ──
        ProgressCertificate::withoutTenantScope()->updateOrCreate(
            ['tenant_id' => $tid, 'number' => 'IPC-001'],
            ['project_id' => $project->id, 'contract_id' => $contract?->id,
                'subcontract_agreement_id' => $agreement->id,
                'period_start' => now()->startOfMonth()->toDateString(),
                'period_end' => now()->endOfMonth()->toDateString(),
                'gross_amount' => 420000, 'retention_percent' => 10,
                'advance_recovery' => 30000, 'status' => 'certified']
        );

        // ── Documents with line items (new demo docs; existing ones untouched) ──
        if ($client) {
            $invoice = Invoice::withoutTenantScope()->firstOrCreate(
                ['number' => 'INV-DEMO-LINES'],
                ['tenant_id' => $tid, 'client_id' => $client->id, 'project_id' => $project->id,
                    'amount' => 0, 'vat' => 0, 'total' => 0, 'paid' => 0,
                    'issue_date' => now()->toDateString(), 'due_date' => now()->addDays(30)->toDateString(),
                    'status' => 'unpaid', 'currency' => config('upc.currency', 'SAR')]
            );
            foreach ([['Concrete works — foundations', 100, 'm3', 620], ['HVAC ductwork', 240, 'm2', 180]] as $i => [$desc, $qty, $unit, $price]) {
                InvoiceItem::withoutTenantScope()->updateOrCreate(
                    ['tenant_id' => $tid, 'invoice_id' => $invoice->id, 'description' => $desc],
                    ['qty' => $qty, 'unit' => $unit, 'unit_price' => $price, 'tax_rate' => 15, 'sort' => $i]
                );
            }
        }

        $quotation = Quotation::withoutTenantScope()->firstOrCreate(
            ['number' => 'QT-DEMO-LINES'],
            ['tenant_id' => $tid, 'client_name' => $client?->name, 'subject' => 'MEP works quotation (demo)',
                'amount' => 0, 'date' => now()->toDateString(), 'status' => 'draft',
                'currency' => config('upc.currency', 'SAR')]
        );
        QuotationItem::withoutTenantScope()->updateOrCreate(
            ['tenant_id' => $tid, 'quotation_id' => $quotation->id, 'description' => 'Chiller supply and commissioning'],
            ['qty' => 2, 'unit' => 'unit', 'unit_price' => 145000, 'discount' => 10000, 'tax_rate' => 15, 'sort' => 0]
        );

        if ($supplier) {
            $po = PurchaseOrder::withoutTenantScope()->firstOrCreate(
                ['number' => 'PO-DEMO-LINES'],
                ['tenant_id' => $tid, 'supplier_id' => $supplier->id, 'project_id' => $project->id,
                    'description' => 'Materials order (demo)', 'amount' => 0,
                    'date' => now()->toDateString(), 'status' => 'approved',
                    'currency' => config('upc.currency', 'SAR')]
            );
            $line = PurchaseOrderItem::withoutTenantScope()->updateOrCreate(
                ['tenant_id' => $tid, 'purchase_order_id' => $po->id, 'description' => $item?->name ?? 'Building materials'],
                ['qty' => 50, 'unit' => $item?->unit ?? 'pcs', 'unit_price' => 120,
                    'tax_rate' => 15, 'inventory_item_id' => $item?->id, 'sort' => 0]
            );
            // Partial goods receipt (idempotent: created once, increments received_qty once)
            if ($item) {
                StockMovement::withoutTenantScope()->firstOrCreate(
                    ['tenant_id' => $tid, 'purchase_order_item_id' => $line->id, 'note' => 'GRN PO-DEMO-LINES'],
                    ['inventory_item_id' => $item->id, 'warehouse_id' => $warehouse->id,
                        'project_id' => $project->id, 'type' => 'receipt', 'qty' => 20,
                        'date' => now()->toDateString()]
                );
            }
        }
    }
}
