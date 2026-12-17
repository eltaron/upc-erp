<?php

namespace App\EInvoicing;

use App\Models\Invoice;
use App\Models\Tenant;
use Illuminate\Support\Str;

/**
 * ZATCA (Saudi) e-invoice: UBL 2.1 XML for a simplified/standard tax
 * invoice plus the TLV QR payload. Cryptographic stamp (XAdES signature,
 * PIH chain, CSID) is applied by the clearance/reporting gateway once the
 * taxpayer is onboarded with ZATCA — see EInvoiceGateway.
 */
class ZatcaInvoiceBuilder
{
    /** @return array{uuid:string, xml:string, qr:string, hash:string} */
    public function build(Invoice $invoice, ?Tenant $tenant = null, string $type = 'simplified'): array
    {
        $invoice->loadMissing(['client', 'items']);
        $seller = $this->seller($tenant);
        $uuid = (string) Str::uuid();
        $issued = ($invoice->issue_date ?? now())->format('Y-m-d');
        $time = now()->format('H:i:s');
        $currency = strtoupper((string) ($invoice->currency ?? 'SAR'));
        $lines = $this->lines($invoice);
        $taxable = round(array_sum(array_column($lines, 'net')), 2);
        $vat = round((float) $invoice->vat, 2);
        $total = round((float) $invoice->total, 2);
        $qr = QrTlv::encode($seller['name'], $seller['vat'], $issued.'T'.$time.'Z',
            number_format($total, 2, '.', ''), number_format($vat, 2, '.', ''));

        $lineXml = '';
        foreach ($lines as $i => $line) {
            $id = $i + 1;
            $lineXml .= <<<XML
              <cac:InvoiceLine>
                <cbc:ID>{$id}</cbc:ID>
                <cbc:InvoicedQuantity unitCode="PCE">{$this->n($line['qty'])}</cbc:InvoicedQuantity>
                <cbc:LineExtensionAmount currencyID="{$currency}">{$this->n($line['net'])}</cbc:LineExtensionAmount>
                <cac:TaxTotal><cbc:TaxAmount currencyID="{$currency}">{$this->n($line['tax'])}</cbc:TaxAmount>
                  <cbc:RoundingAmount currencyID="{$currency}">{$this->n($line['net'] + $line['tax'])}</cbc:RoundingAmount></cac:TaxTotal>
                <cac:Item><cbc:Name>{$this->e($line['description'])}</cbc:Name>
                  <cac:ClassifiedTaxCategory><cbc:ID>S</cbc:ID><cbc:Percent>{$this->n($line['rate'])}</cbc:Percent>
                  <cac:TaxScheme><cbc:ID>VAT</cbc:ID></cac:TaxScheme></cac:ClassifiedTaxCategory></cac:Item>
                <cac:Price><cbc:PriceAmount currencyID="{$currency}">{$this->n($line['unit_price'])}</cbc:PriceAmount></cac:Price>
              </cac:InvoiceLine>
            XML;
        }

        $subtype = $type === 'standard' ? '0100000' : '0200000';
        $buyerName = $this->e($invoice->client?->name ?? 'Walk-in customer');
        $buyerVat = $this->e($invoice->client?->vat_number ?? '');
        $xml = <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2" xmlns:ext="urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2">
          <cbc:ProfileID>reporting:1.0</cbc:ProfileID>
          <cbc:ID>{$this->e($invoice->number)}</cbc:ID>
          <cbc:UUID>{$uuid}</cbc:UUID>
          <cbc:IssueDate>{$issued}</cbc:IssueDate>
          <cbc:IssueTime>{$time}</cbc:IssueTime>
          <cbc:InvoiceTypeCode name="{$subtype}">388</cbc:InvoiceTypeCode>
          <cbc:DocumentCurrencyCode>{$currency}</cbc:DocumentCurrencyCode>
          <cbc:TaxCurrencyCode>{$currency}</cbc:TaxCurrencyCode>
          <cac:AdditionalDocumentReference><cbc:ID>QR</cbc:ID><cac:Attachment><cbc:EmbeddedDocumentBinaryObject mimeCode="text/plain">{$qr}</cbc:EmbeddedDocumentBinaryObject></cac:Attachment></cac:AdditionalDocumentReference>
          <cac:AccountingSupplierParty><cac:Party>
            <cac:PostalAddress><cbc:StreetName>{$this->e($seller['street'])}</cbc:StreetName><cbc:CityName>{$this->e($seller['city'])}</cbc:CityName><cbc:PostalZone>{$this->e($seller['postal'])}</cbc:PostalZone><cac:Country><cbc:IdentificationCode>SA</cbc:IdentificationCode></cac:Country></cac:PostalAddress>
            <cac:PartyTaxScheme><cbc:CompanyID>{$this->e($seller['vat'])}</cbc:CompanyID><cac:TaxScheme><cbc:ID>VAT</cbc:ID></cac:TaxScheme></cac:PartyTaxScheme>
            <cac:PartyLegalEntity><cbc:RegistrationName>{$this->e($seller['name'])}</cbc:RegistrationName></cac:PartyLegalEntity>
          </cac:Party></cac:AccountingSupplierParty>
          <cac:AccountingCustomerParty><cac:Party>
            <cac:PartyTaxScheme><cbc:CompanyID>{$buyerVat}</cbc:CompanyID><cac:TaxScheme><cbc:ID>VAT</cbc:ID></cac:TaxScheme></cac:PartyTaxScheme>
            <cac:PartyLegalEntity><cbc:RegistrationName>{$buyerName}</cbc:RegistrationName></cac:PartyLegalEntity>
          </cac:Party></cac:AccountingCustomerParty>
          <cac:TaxTotal><cbc:TaxAmount currencyID="{$currency}">{$this->n($vat)}</cbc:TaxAmount>
            <cac:TaxSubtotal><cbc:TaxableAmount currencyID="{$currency}">{$this->n($taxable)}</cbc:TaxableAmount>
            <cbc:TaxAmount currencyID="{$currency}">{$this->n($vat)}</cbc:TaxAmount>
            <cac:TaxCategory><cbc:ID>S</cbc:ID><cbc:Percent>{$this->n($this->vatRate($invoice))}</cbc:Percent><cac:TaxScheme><cbc:ID>VAT</cbc:ID></cac:TaxScheme></cac:TaxCategory></cac:TaxSubtotal>
          </cac:TaxTotal>
          <cac:LegalMonetaryTotal>
            <cbc:LineExtensionAmount currencyID="{$currency}">{$this->n($taxable)}</cbc:LineExtensionAmount>
            <cbc:TaxExclusiveAmount currencyID="{$currency}">{$this->n($taxable)}</cbc:TaxExclusiveAmount>
            <cbc:TaxInclusiveAmount currencyID="{$currency}">{$this->n($total)}</cbc:TaxInclusiveAmount>
            <cbc:PayableAmount currencyID="{$currency}">{$this->n($total)}</cbc:PayableAmount>
          </cac:LegalMonetaryTotal>
        {$lineXml}
        </Invoice>
        XML;

        return ['uuid' => $uuid, 'xml' => $xml, 'qr' => $qr, 'hash' => hash('sha256', $xml)];
    }

    private function lines(Invoice $invoice): array
    {
        if ($invoice->items->isNotEmpty()) {
            return $invoice->items->map(fn ($i) => [
                'description' => $i->description, 'qty' => (float) $i->qty,
                'unit_price' => (float) $i->unit_price, 'rate' => (float) $i->tax_rate,
                'net' => round((float) $i->qty * (float) $i->unit_price - (float) $i->discount, 2),
                'tax' => (float) $i->tax_amount,
            ])->all();
        }

        return [[
            'description' => $invoice->getTranslation('description', 'en', false) ?: 'Services',
            'qty' => 1.0, 'unit_price' => (float) $invoice->amount, 'rate' => $this->vatRate($invoice),
            'net' => (float) $invoice->amount, 'tax' => (float) $invoice->vat,
        ]];
    }

    private function vatRate(Invoice $invoice): float
    {
        return (float) config('saas.einvoice.vat_rate', config('upc.vat_rate', 15));
    }

    private function seller(?Tenant $tenant): array
    {
        return [
            'name' => (string) config('saas.einvoice.seller_name', $tenant?->name ?? 'Company'),
            'vat' => (string) config('saas.einvoice.seller_vat', ''),
            'street' => (string) config('saas.einvoice.seller_street', ''),
            'city' => (string) config('saas.einvoice.seller_city', ''),
            'postal' => (string) config('saas.einvoice.seller_postal', ''),
        ];
    }

    private function n(float $v): string
    {
        return number_format($v, 2, '.', '');
    }

    private function e(?string $v): string
    {
        return htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
