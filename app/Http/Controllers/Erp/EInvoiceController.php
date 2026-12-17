<?php

namespace App\Http\Controllers\Erp;

use App\EInvoicing\EtaDocumentBuilder;
use App\EInvoicing\SandboxGateway;
use App\EInvoicing\ZatcaInvoiceBuilder;
use App\Http\Controllers\Controller;
use App\Models\EInvoice;
use App\Models\Invoice;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Sprint 15 — e-invoicing: generate (ZATCA XML+QR / ETA JSON), submit, download. */
class EInvoiceController extends Controller
{
    private function guard(): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('e-invoicing') && ! $tenant->entitledTo('finance')) {
            abort(403, tr('الفوترة الإلكترونية غير مشمولة في خطة الاشتراك', 'E-invoicing is not included in your plan'));
        }
    }

    public function index(): JsonResponse
    {
        $this->guard();

        return response()->json(['data' => EInvoice::query()->with('invoice:id,number')
            ->orderByDesc('id')->limit(100)->get()
            ->map(fn ($d) => $this->payload($d))->values()]);
    }

    public function generate(Request $request, int $invoiceId): JsonResponse
    {
        $this->guard();
        $data = $request->validate([
            'authority' => 'required|string|in:zatca,eta',
            'documentType' => 'nullable|string|in:simplified,standard',
        ]);
        $invoice = Invoice::query()->findOrFail($invoiceId);
        abort_if($invoice->status === 'cancelled', 422,
            tr('لا يمكن إصدار فاتورة إلكترونية لفاتورة ملغاة', 'Cannot e-invoice a cancelled invoice'));
        $tenant = app(TenantContext::class)->get();

        if ($data['authority'] === 'zatca') {
            $built = app(ZatcaInvoiceBuilder::class)
                ->build($invoice, $tenant, $data['documentType'] ?? 'simplified');
            $attributes = ['document_type' => $data['documentType'] ?? 'simplified',
                'uuid' => $built['uuid'], 'payload' => $built['xml'],
                'qr_payload' => $built['qr'], 'document_hash' => $built['hash']];
        } else {
            $built = app(EtaDocumentBuilder::class)->build($invoice, $tenant);
            $attributes = ['document_type' => 'invoice', 'uuid' => $built['uuid'],
                'payload' => $built['json'], 'qr_payload' => null, 'document_hash' => $built['hash']];
        }

        $doc = EInvoice::updateOrCreate(
            ['invoice_id' => $invoice->id, 'authority' => $data['authority']],
            array_merge($attributes, ['status' => 'generated', 'response' => null, 'submitted_at' => null])
        );

        return response()->json($this->payload($doc), 201);
    }

    public function submit(int $id): JsonResponse
    {
        $this->guard();
        $doc = EInvoice::query()->findOrFail($id);
        abort_unless($doc->status === 'generated', 422,
            tr('المستند تم إرساله بالفعل أو غير جاهز', 'Document already submitted or not ready'));
        // Production gateway would be resolved from config with real
        // credentials; sandbox stub ships by default (see report).
        $result = app(SandboxGateway::class)->submit($doc);
        $doc->forceFill(['status' => $result['status'], 'response' => $result,
            'submitted_at' => now()])->save();

        return response()->json($this->payload($doc->fresh()));
    }

    public function download(int $id): Response
    {
        $this->guard();
        $doc = EInvoice::query()->with('invoice:id,number')->findOrFail($id);
        $isXml = $doc->authority === 'zatca';

        return response($doc->payload, 200, [
            'Content-Type' => $isXml ? 'application/xml' : 'application/json',
            'Content-Disposition' => 'attachment; filename="e-invoice-'.$doc->invoice->number
                .($isXml ? '.xml' : '.json').'"',
        ]);
    }

    private function payload(EInvoice $d): array
    {
        return [
            'id' => $d->id, 'invoiceId' => $d->invoice_id,
            'invoiceNumber' => $d->invoice?->number,
            'authority' => $d->authority, 'documentType' => $d->document_type,
            'uuid' => $d->uuid, 'status' => $d->status,
            'qrPayload' => $d->qr_payload, 'documentHash' => $d->document_hash,
            'response' => $d->response,
            'submittedAt' => $d->submitted_at?->toIso8601String(),
        ];
    }
}
