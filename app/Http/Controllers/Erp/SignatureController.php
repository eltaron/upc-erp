<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\SignatureRequest;
use App\Saas\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Sprint 14 — staff side of contract e-signature. */
class SignatureController extends Controller
{
    private function guard(): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo('e-signature') && ! $tenant->entitledTo('contracts')) {
            abort(403, tr('التوقيع الإلكتروني غير مشمول في خطة الاشتراك', 'E-signature is not included in your plan'));
        }
    }

    public function store(Request $request): JsonResponse
    {
        $this->guard();
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'body' => 'required|string|max:50000',
            'signerName' => 'required|string|max:120',
            'signerEmail' => 'nullable|email|max:160',
            'signerPhone' => 'nullable|string|max:40',
            'subjectType' => 'nullable|string|max:40',
            'subjectId' => 'nullable|integer',
            'expiresInDays' => 'nullable|integer|min:1|max:90',
        ]);
        [$row, $token] = SignatureRequest::issue([
            'created_by' => $request->user()->id,
            'title' => $data['title'], 'body' => $data['body'],
            'signer_name' => $data['signerName'], 'signer_email' => $data['signerEmail'] ?? null,
            'signer_phone' => $data['signerPhone'] ?? null,
            'subject_type' => $data['subjectType'] ?? 'custom', 'subject_id' => $data['subjectId'] ?? null,
            'expires_at' => now()->addDays($data['expiresInDays'] ?? 14),
            'status' => 'sent',
        ]);

        return response()->json([
            'id' => $row->id, 'status' => $row->status,
            'signUrl' => url('/sign/'.$token), // shown once; only the hash is stored
            'expiresAt' => $row->expires_at?->toIso8601String(),
        ], 201);
    }

    public function index(): JsonResponse
    {
        $this->guard();

        return response()->json(['data' => SignatureRequest::query()->orderByDesc('id')->limit(100)->get()
            ->map(fn ($r) => ['id' => $r->id, 'title' => $r->title, 'signerName' => $r->signer_name,
                'status' => $r->isExpired() ? 'expired' : $r->status,
                'signedAt' => $r->signed_at?->toIso8601String(),
                'documentHash' => $r->document_hash])->values()]);
    }

    /** Printable signed record (HTML; print-to-PDF from the browser). */
    public function record(int $id): Response
    {
        $this->guard();
        $row = SignatureRequest::query()->findOrFail($id);
        abort_unless($row->status === 'signed', 422, tr('لم يتم التوقيع بعد', 'Not signed yet'));

        return response($row->signedRecordHtml(), 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }
}
