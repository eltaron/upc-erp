<?php

namespace App\Http\Controllers;

use App\Models\SignatureRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Sprint 14 — public signer page (tokenised link, no account needed). */
class SignController extends Controller
{
    private function resolve(string $token): SignatureRequest
    {
        $row = SignatureRequest::findByToken($token);
        abort_unless($row, 404, tr('رابط التوقيع غير صالح', 'Invalid signing link'));
        if ($row->isExpired() && $row->status !== 'expired') {
            $row->forceFill(['status' => 'expired'])->save();
            $row->recordEvent('expired');
        }

        return $row;
    }

    public function show(Request $request, string $token): View
    {
        $row = $this->resolve($token);
        if ($row->status === 'sent') {
            $row->forceFill(['status' => 'viewed', 'viewed_at' => now()])->save();
            $row->recordEvent('viewed', $request->ip());
        }

        return view('sign.show', ['request' => $row, 'token' => $token]);
    }

    public function sign(Request $request, string $token): JsonResponse|RedirectResponse
    {
        $row = $this->resolve($token);
        abort_unless(in_array($row->status, ['sent', 'viewed'], true), 422,
            tr('لا يمكن التوقيع على هذا الطلب الآن', 'This request can no longer be signed'));
        $data = $request->validate([
            'type' => 'required|string|in:typed,drawn',
            'signature' => 'required|string|max:500000',
            'agree' => 'accepted',
        ]);
        if ($data['type'] === 'drawn') {
            abort_unless(str_starts_with($data['signature'], 'data:image/png;base64,'), 422,
                tr('صيغة التوقيع المرسوم غير صالحة', 'Invalid drawn signature'));
        }
        $row->sign($data['type'], $data['signature'], $request->ip(), $request->userAgent());

        return $request->wantsJson()
            ? response()->json(['status' => 'signed', 'documentHash' => $row->document_hash])
            : redirect()->route('sign.show', $token)->with('signed', true);
    }

    public function decline(Request $request, string $token): JsonResponse|RedirectResponse
    {
        $row = $this->resolve($token);
        abort_unless(in_array($row->status, ['sent', 'viewed'], true), 422);
        $row->forceFill(['status' => 'declined'])->save();
        $row->recordEvent('declined', $request->ip());

        return $request->wantsJson()
            ? response()->json(['status' => 'declined'])
            : redirect()->route('sign.show', $token);
    }
}
