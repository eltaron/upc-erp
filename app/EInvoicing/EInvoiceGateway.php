<?php

namespace App\EInvoicing;

use App\Models\EInvoice;

/**
 * Clearance/reporting submission contract. A production implementation
 * needs the taxpayer's ZATCA CSID / ETA e-seal + API credentials; the
 * shipped sandbox stub simulates the authority response so the full flow
 * (generate → submit → status) works end-to-end in development.
 */
interface EInvoiceGateway
{
    /** @return array{status:string, reference:?string, warnings:array, simulated:bool} */
    public function submit(EInvoice $document): array;
}
