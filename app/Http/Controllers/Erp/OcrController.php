<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\OcrDocument;
use App\Ocr\InvoiceExtractor;
use App\Ocr\OcrService;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Sprint 14 — OCR intake: upload an invoice/document, extract fields and
 * create a DRAFT payable (pending expense) for human review/approval.
 */
class OcrController extends Controller
{
    private function guard(): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('ocr') && ! $tenant->entitledTo('finance')) {
            abort(403, tr('وحدة OCR غير مشمولة في خطة الاشتراك', 'OCR is not included in your plan'));
        }
    }

    public function store(Request $request, OcrService $ocr, InvoiceExtractor $extractor): JsonResponse
    {
        $this->guard();
        $request->validate([
            'file' => 'required|file|max:10240|mimes:jpg,jpeg,png,webp,pdf,txt',
            'projectId' => 'nullable|integer',
        ]);
        $file = $request->file('file');
        $path = $file->store('ocr/'.(app(TenantContext::class)->id() ?? 'shared'), 'local');
        $driver = $ocr->driver();
        $text = $driver->extractText(Storage::disk('local')->path($path), $file->getMimeType());
        $fields = $extractor->extract($text);

        $expense = null;
        if (($fields['total'] ?? 0) > 0) {
            $expense = Expense::create([
                'date' => $fields['date'] ?? now()->toDateString(),
                'category' => 'ocr-invoice',
                'description' => trim(($fields['supplier'] ?? 'OCR invoice')
                    .($fields['invoice_no'] ? ' #'.$fields['invoice_no'] : '')),
                'amount' => $fields['total'],
                'project_id' => $request->input('projectId'),
                'status' => 'pending', // draft payable — needs human approval
                'user_id' => $request->user()->id,
                'meta' => ['ocr' => true, 'vat' => $fields['vat'], 'currency' => $fields['currency']],
            ]);
        }

        $doc = OcrDocument::create([
            'uploaded_by' => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path, 'mime' => $file->getMimeType(),
            'driver' => $driver->name(),
            'status' => $text !== '' ? 'processed' : 'failed',
            'raw_text' => $text ?: null, 'extracted' => $fields,
            'expense_id' => $expense?->id,
        ]);

        return response()->json([
            'id' => $doc->id, 'driver' => $doc->driver, 'status' => $doc->status,
            'extracted' => $fields, 'draftExpenseId' => $expense?->id,
            'needsManualEntry' => $text === '',
        ], 201);
    }

    public function index(): JsonResponse
    {
        $this->guard();

        return response()->json(['data' => OcrDocument::query()->orderByDesc('id')->limit(100)->get()
            ->map(fn ($d) => ['id' => $d->id, 'name' => $d->original_name, 'driver' => $d->driver,
                'status' => $d->status, 'extracted' => $d->extracted, 'expenseId' => $d->expense_id,
                'createdAt' => $d->created_at?->toIso8601String()])->values()]);
    }
}
