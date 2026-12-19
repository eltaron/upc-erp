<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\SignatureRequest;
use App\Ocr\InvoiceExtractor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Sprint 14: OCR intake + e-signature. */
class OcrSignatureTest extends TestCase
{
    public function test_invoice_extractor_arabic_and_english(): void
    {
        $fields = (new InvoiceExtractor)->extract(
            "شركة النور للتوريدات\nرقم الفاتورة: INV-2026-55\nالتاريخ 2026-12-01\n"
            ."المبلغ قبل الضريبة: 1,000.00\nضريبة القيمة المضافة: 150.00\nالإجمالي المستحق: 1,150.00 ر.س"
        );
        $this->assertSame('INV-2026-55', $fields['invoice_no']);
        $this->assertSame('2026-12-01', $fields['date']);
        $this->assertSame(1000.0, $fields['subtotal']);
        $this->assertSame(150.0, $fields['vat']);
        $this->assertSame(1150.0, $fields['total']);
        $this->assertSame('SAR', $fields['currency']);
    }

    public function test_ocr_upload_creates_draft_payable(): void
    {
        Storage::fake('local');
        $this->actingAs($this->staff('admin'));
        $file = UploadedFile::fake()->createWithContent('invoice.txt',
            "Acme Supplies\nInvoice No: A-99\nDate: 2026-11-20\nSubtotal: 2000\nVAT: 300\nGrand Total: 2300 SAR");

        $res = $this->post('/erp/api/ocr/documents', ['file' => $file], ['Accept' => 'application/json'])
            ->assertCreated();
        $this->assertSame(2300.0, (float) $res->json('extracted.total'));
        $expense = Expense::findOrFail($res->json('draftExpenseId'));
        $this->assertSame('pending', $expense->status); // draft, needs approval
        $this->assertSame(2300.0, (float) $expense->amount);
        $this->assertDatabaseHas('ocr_documents', ['id' => $res->json('id'), 'expense_id' => $expense->id]);
    }

    public function test_signature_flow_typed_with_audit_and_hash(): void
    {
        $this->actingAs($this->staff('admin'));
        $res = $this->api('POST', '/erp/api/signatures', [
            'title' => 'عقد مقاولات', 'body' => '<p>بنود العقد...</p>',
            'signerName' => 'Ahmed Buyer', 'signerEmail' => 'buyer@example.com',
        ])->assertCreated();
        $url = $res->json('signUrl');
        $token = basename(parse_url($url, PHP_URL_PATH));
        $row = SignatureRequest::findOrFail($res->json('id'));
        $this->assertSame(hash('sha256', $token), $row->token_hash); // only hash stored

        $this->flushSession();
        $this->get("/sign/{$token}")->assertOk()->assertSee('عقد مقاولات', false);
        $this->assertSame('viewed', $row->fresh()->status);

        $signed = $this->postJson("/sign/{$token}", [
            'type' => 'typed', 'signature' => 'Ahmed Buyer', 'agree' => true,
        ])->assertOk()->assertJsonPath('status', 'signed');
        $this->assertSame(64, strlen($signed->json('documentHash')));
        $fresh = $row->fresh();
        $this->assertNotNull($fresh->signed_at);
        $this->assertSame(['created', 'viewed', 'signed'], collect($fresh->audit)->pluck('event')->all());

        // Cannot sign twice.
        $this->postJson("/sign/{$token}", ['type' => 'typed', 'signature' => 'X', 'agree' => true])
            ->assertStatus(422);

        $this->actingAs($this->staff('admin'), 'web');
        $this->get("/erp/api/signatures/{$row->id}/record")->assertOk()
            ->assertSee($fresh->document_hash, false);
    }

    public function test_drawn_signature_and_decline_and_expiry(): void
    {
        [$row, $token] = SignatureRequest::issue([
            'title' => 'T', 'body' => 'B', 'signer_name' => 'S', 'status' => 'sent',
        ]);
        $png = 'data:image/png;base64,'.base64_encode('fake-png-bytes');
        $this->postJson("/sign/{$token}", ['type' => 'drawn', 'signature' => $png, 'agree' => true])
            ->assertOk();
        $this->assertSame('drawn', $row->fresh()->signature_type);

        [$row2, $token2] = SignatureRequest::issue([
            'title' => 'T2', 'body' => 'B', 'signer_name' => 'S', 'status' => 'sent',
        ]);
        $this->postJson("/sign/{$token2}/decline")->assertOk()->assertJsonPath('status', 'declined');

        [$row3, $token3] = SignatureRequest::issue([
            'title' => 'T3', 'body' => 'B', 'signer_name' => 'S', 'status' => 'sent',
            'expires_at' => now()->subDay(),
        ]);
        $this->get("/sign/{$token3}")->assertOk();
        $this->assertSame('expired', $row3->fresh()->status);
        $this->get('/sign/not-a-real-token')->assertNotFound();
    }
}
