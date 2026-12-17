<?php

namespace Tests\Feature;

use App\EInvoicing\QrTlv;
use App\Models\EInvoice;
use App\Models\Invoice;
use Tests\TestCase;

/** Sprint 15: ZATCA + ETA e-invoicing. */
class EInvoicingTest extends TestCase
{
    private function invoice(): Invoice
    {
        return Invoice::where('status', '!=', 'cancelled')->where('total', '>', 0)->firstOrFail();
    }

    public function test_qr_tlv_round_trip(): void
    {
        $qr = QrTlv::encode('UPC Company', '300000000000003', '2026-12-17T10:00:00Z', '1150.00', '150.00');
        $decoded = QrTlv::decode($qr);
        $this->assertSame('UPC Company', $decoded[1]);
        $this->assertSame('300000000000003', $decoded[2]);
        $this->assertSame('1150.00', $decoded[4]);
        $this->assertSame('150.00', $decoded[5]);
    }

    public function test_zatca_generation_produces_valid_ubl_xml_and_qr(): void
    {
        config(['saas.einvoice.seller_name' => 'UPC Company', 'saas.einvoice.seller_vat' => '300000000000003']);
        $invoice = $this->invoice();
        $this->actingAs($this->staff('admin'));

        $res = $this->api('POST', "/erp/api/e-invoices/{$invoice->id}/generate", ['authority' => 'zatca'])
            ->assertCreated()->assertJsonPath('status', 'generated');
        $doc = EInvoice::findOrFail($res->json('id'));

        $xml = simplexml_load_string($doc->payload);
        $this->assertNotFalse($xml, 'UBL XML must be well-formed');
        $xml->registerXPathNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $this->assertSame($invoice->number, (string) $xml->xpath('//cbc:ID')[0]);
        $this->assertStringContainsString('InvoiceTypeCode', $doc->payload);
        $this->assertStringContainsString(number_format((float) $invoice->total, 2, '.', ''), $doc->payload);

        $qr = QrTlv::decode($doc->qr_payload);
        $this->assertSame('UPC Company', $qr[1]);
        $this->assertSame(number_format((float) $invoice->total, 2, '.', ''), $qr[4]);

        // Download returns the XML file.
        $this->get("/erp/api/e-invoices/{$doc->id}/download")->assertOk()
            ->assertHeader('Content-Type', 'application/xml');
    }

    public function test_eta_generation_produces_valid_json_document(): void
    {
        config(['saas.einvoice.seller_name' => 'UPC Egypt', 'saas.einvoice.seller_tax_id' => '123-456-789']);
        $invoice = $this->invoice();
        $this->actingAs($this->staff('admin'));

        $res = $this->api('POST', "/erp/api/e-invoices/{$invoice->id}/generate", ['authority' => 'eta'])
            ->assertCreated();
        $doc = EInvoice::findOrFail($res->json('id'));
        $json = json_decode($doc->payload, true);
        $this->assertSame('I', $json['documentType']);
        $this->assertSame('UPC Egypt', $json['issuer']['name']);
        $this->assertSame((string) $invoice->number, $json['internalID']);
        $this->assertEqualsWithDelta((float) $invoice->total, $json['totalAmount'], 0.01);
        $this->assertNotEmpty($json['invoiceLines']);
        $this->assertSame('T1', $json['taxTotals'][0]['taxType']);
    }

    public function test_submit_flow_sandbox_statuses_and_no_double_submit(): void
    {
        $invoice = $this->invoice();
        $this->actingAs($this->staff('admin'));

        $id = $this->api('POST', "/erp/api/e-invoices/{$invoice->id}/generate",
            ['authority' => 'zatca', 'documentType' => 'standard'])->assertCreated()->json('id');
        $submitted = $this->api('POST', "/erp/api/e-invoices/{$id}/submit")->assertOk()
            ->assertJsonPath('status', 'cleared'); // standard → clearance
        $this->assertTrue($submitted->json('response.simulated'));
        $this->api('POST', "/erp/api/e-invoices/{$id}/submit")->assertStatus(422);

        $etaId = $this->api('POST', "/erp/api/e-invoices/{$invoice->id}/generate",
            ['authority' => 'eta'])->assertCreated()->json('id');
        $this->api('POST', "/erp/api/e-invoices/{$etaId}/submit")->assertOk()
            ->assertJsonPath('status', 'submitted');
    }
}
