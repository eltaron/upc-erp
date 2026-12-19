<?php

namespace App\EInvoicing;

use App\Models\EInvoice;
use Illuminate\Support\Str;

/** Simulated authority: ZATCA standard → cleared, simplified → reported,
 *  ETA → submitted. Clearly flagged simulated=true in every response. */
class SandboxGateway implements EInvoiceGateway
{
    public function submit(EInvoice $document): array
    {
        $status = match (true) {
            $document->authority === 'eta' => 'submitted',
            $document->document_type === 'standard' => 'cleared',
            default => 'reported',
        };

        return [
            'status' => $status,
            'reference' => strtoupper($document->authority).'-SANDBOX-'.strtoupper(Str::random(8)),
            'warnings' => ['Sandbox simulation — not submitted to the real authority. '
                .'Real submission requires taxpayer onboarding credentials (ZATCA CSID / ETA e-seal).'],
            'simulated' => true,
        ];
    }
}
