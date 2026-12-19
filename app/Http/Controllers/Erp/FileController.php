<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Authenticated download for private uploads (Sprint 7). Tenant-scoped by path. */
class FileController extends Controller
{
    public function download(Request $request, string $path): BinaryFileResponse
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        abort_if(str_contains($path, '..') || ! str_starts_with($path, 'uploads/'), 404);

        // Private uploads live under uploads/tenant-{id}/… — enforce tenant match
        // (platform admins may access any tenant's files for support).
        if (preg_match('#^uploads/tenant-(\d+)/#', $path, $m)) {
            $tenantId = app(\App\Saas\TenantContext::class)->id();
            abort_unless($request->user()->isPlatformAdmin()
                || ($tenantId !== null && (int) $m[1] === (int) $tenantId)
                || (int) ($request->user()->tenant_id ?? 0) === (int) $m[1], 403);
            abort_unless(Storage::disk('local')->exists($path), 404);
            $file = Storage::disk('local')->path($path);
        } else {
            // Legacy public uploads: still require staff auth through this route.
            abort_unless(Storage::disk('public')->exists($path), 404);
            $file = Storage::disk('public')->path($path);
        }

        $mime = mime_content_type($file) ?: 'application/octet-stream';
        $inline = str_starts_with($mime, 'image/') || $mime === 'application/pdf';

        return response()->download($file, basename($file), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.basename($file).'"',
        ]);
    }
}
