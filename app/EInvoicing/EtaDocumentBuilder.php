<?php

namespace App\EInvoicing;

use App\Models\Invoice;
use App\Models\Tenant;

/**
 * ETA (Egyptian Tax Authority) e-invoice JSON document, following the
 * ETA document structure (issuer/receiver/invoiceLines/taxTotals).
 * Signing with the taxpayer e-seal certificate and submission happen in
 * the gateway once ETA onboarding credentials exist.
 */
class EtaDocumentBuilder
{
    /** @return array{uuid:string, json:string, document:array, hash:string} */
    public function build(Invoice $invoice, ?Tenant $tenant = null): array
    {
        $invoice->loadMissing(['client', 'items']);
        $currency = strtoupper((string) ($invoice->currency ?? 'EGP'));
        $vatRate = (float) config('saas.einvoice.vat_rate', 14);
        $lines = [];
        $items = $invoice->items->isNotEmpty() ? $invoice->items : collect([(object) [
            'description' => $invoice->getTranslation('description', 'en', false) ?: 'Services',
            'qty' => 1, 'unit_price' => (float) $invoice->amount, 'discount' => 0,
            'tax_rate' => $vatRate, 'tax_amount' => (float) $invoice->vat,
        ]]);
        foreach ($items as $item) {
            $net = round((float) $item->qty * (float) $item->unit_price - (float) ($item->discount ?? 0), 2);
            $lines[] = [
                'description' => $item->description,
                'itemType' => 'GS1',
                'itemCode' => '10000000',
                'unitType' => 'EA',
                'quantity' => (float) $item->qty,
                'unitValue' => ['currencySold' => $currency, 'amountEGP' => round((float) $item->unit_price, 2)],
                'salesTotal' => round((float) $item->qty * (float) $item->unit_price, 2),
                'discount' => ['rate' => 0, 'amount' => round((float) ($item->discount ?? 0), 2)],
                'netTotal' => $net,
                'taxableItems' => [[
                    'taxType' => 'T1', // VAT
                    'amount' => round((float) $item->tax_amount, 2),
                    'subType' => 'V009',
                    'rate' => (float) $item->tax_rate,
                ]],
                'total' => round($net + (float) $item->tax_amount, 2),
            ];
        }

        $document = [
            'issuer' => [
                'type' => 'B',
                'id' => (string) config('saas.einvoice.seller_tax_id', ''),
                'name' => (string) config('saas.einvoice.seller_name', $tenant?->name ?? 'Company'),
                'address' => [
                    'country' => 'EG',
                    'governate' => (string) config('saas.einvoice.seller_city', 'Cairo'),
                    'regionCity' => (string) config('saas.einvoice.seller_city', 'Cairo'),
                    'street' => (string) config('saas.einvoice.seller_street', ''),
                    'buildingNumber' => '1',
                ],
            ],
            'receiver' => [
                'type' => $invoice->client?->vat_number ? 'B' : 'P',
                'id' => (string) ($invoice->client?->vat_number ?? ''),
                'name' => $invoice->client?->name ?? 'Customer',
                'address' => ['country' => 'EG', 'governate' => $invoice->client?->city ?? 'Cairo',
                    'regionCity' => $invoice->client?->city ?? 'Cairo', 'street' => '', 'buildingNumber' => '1'],
            ],
            'documentType' => 'I',
            'documentTypeVersion' => '1.0',
            'dateTimeIssued' => ($invoice->issue_date ?? now())->format('Y-m-d').'T'.now()->format('H:i:s').'Z',
            'taxpayerActivityCode' => (string) config('saas.einvoice.activity_code', '6201'),
            'internalID' => (string) $invoice->number,
            'invoiceLines' => $lines,
            'totalDiscountAmount' => round(array_sum(array_column(array_column($lines, 'discount'), 'amount')), 2),
            'totalSalesAmount' => round(array_sum(array_column($lines, 'salesTotal')), 2),
            'netAmount' => round(array_sum(array_column($lines, 'netTotal')), 2),
            'taxTotals' => [['taxType' => 'T1', 'amount' => round((float) $invoice->vat, 2)]],
            'totalAmount' => round((float) $invoice->total, 2),
            'extraDiscountAmount' => 0,
            'totalItemsDiscountAmount' => 0,
        ];
        $json = json_encode($document, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return ['uuid' => hash('sha256', $json), 'json' => $json,
            'document' => $document, 'hash' => hash('sha256', $json)];
    }
}
