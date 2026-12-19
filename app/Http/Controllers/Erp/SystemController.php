<?php

namespace App\Http\Controllers\Erp;

use App\Erp\Registry;
use App\Erp\ResourceMapper;
use App\Erp\SettingsBridge;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Client;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Platform-tier system tools (Sprint 7): platform-admin only, POST + CSRF +
 * password re-auth + typed confirmation, audit-logged. Backup is encrypted
 * with the app key; impersonation is marked, expiring and stoppable.
 */
class SystemController extends Controller
{
    public function stats(Request $request): JsonResponse
    {
        $counts = collect(Registry::all())->map(fn ($d) => $d['model']::query()->count());
        $files = collect(Storage::disk('public')->allFiles('uploads'))
            ->merge(Storage::disk('local')->allFiles('uploads'));
        $bytes = collect(Storage::disk('public')->allFiles('uploads'))->sum(fn ($f) => Storage::disk('public')->size($f))
            + collect(Storage::disk('local')->allFiles('uploads'))->sum(fn ($f) => Storage::disk('local')->size($f));

        return response()->json([
            'tables' => $counts,
            'records' => $counts->sum(),
            'uploads' => ['files' => $files->count(), 'bytes' => $bytes],
            'app' => ['laravel' => app()->version(), 'php' => PHP_VERSION, 'env' => app()->environment()],
        ]);
    }

    /** Encrypted JSON export of every collection + settings (platform admin, re-auth). */
    public function backup(Request $request): StreamedResponse
    {
        $this->reauth($request, 'BACKUP');
        $this->audit($request, 'backup', null, 'Encrypted JSON export');

        $data = [];
        foreach (Registry::SETTINGS as $key) {
            $data[$key] = SettingsBridge::get($key);
        }
        foreach (array_keys(Registry::all()) as $res) {
            $map = ResourceMapper::for($res);
            $rows = $map->def()['model']::query()->with(array_column($map->def()['nested'] ?? [], 0))->get();
            $map->prepare($rows);
            $data[$res] = $rows->map(fn ($m) => $map->toUi($m))->values();
        }
        $payload = json_encode(['app' => 'upc-platform', 'version' => 3,
            'exportedAt' => now()->toIso8601String(), 'data' => $data], JSON_UNESCAPED_UNICODE);
        $encrypted = Crypt::encryptString($payload);

        return response()->streamDownload(fn () => print $encrypted,
            'upc-backup-'.now()->format('Y-m-d-His').'.json.enc',
            ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function resetSite(Request $request): JsonResponse
    {
        $this->reauth($request, 'RESET');
        (new SiteContentSeeder)->run();
        $this->audit($request, 'reset', 'settings', 'Website content restored to defaults');

        return response()->json(['ok' => true]);
    }

    public function clearCache(Request $request): JsonResponse
    {
        $this->reauth($request, 'CLEAR');
        Artisan::call('optimize:clear');
        if (app()->isProduction()) {
            Artisan::call('optimize');
        }
        $this->audit($request, 'clear-cache', null, 'Application cache cleared');

        return response()->json(['ok' => true]);
    }

    /** Platform admin opens the client portal AS a client. Marked + expiring + audited. */
    public function impersonate(Request $request, Client $client): RedirectResponse
    {
        $this->reauth($request, 'IMPERSONATE');
        abort_unless($client->portal_access && $client->status === 'active', 422,
            tr('هذا العميل لا يملك دخولاً للبوابة', 'This client has no portal access'));
        abort_if($client->tenant_id !== null && app(\App\Saas\TenantContext::class)->id() !== null
            && (int) $client->tenant_id !== (int) app(\App\Saas\TenantContext::class)->id()
            && ! $request->user()->isPlatformAdmin(), 403);

        $request->session()->put(Auth::guard('client')->getName(), $client->getAuthIdentifier());
        $request->session()->put('impersonation', [
            'staff_id' => $request->user()->id,
            'client_id' => $client->id,
            'expires_at' => now()->addMinutes(30)->timestamp,
        ]);
        $request->session()->put('auth_session_version_client', (int) ($client->session_version ?? 1));
        $this->audit($request, 'impersonate', 'clients', $client->name, $client->id);

        $target = $request->input('to');

        return redirect()->to(url('portal/'.(is_string($target) && preg_match('#^[a-z\-]+(\?id=\d+)?$#', $target) ? $target : '')));
    }

    public function stopImpersonation(Request $request): RedirectResponse
    {
        $marker = $request->session()->get('impersonation');
        Auth::guard('client')->logout();
        $request->session()->forget(['impersonation', 'auth_session_version_client']);
        if ($marker) {
            ActivityLog::create(['user_id' => $marker['staff_id'] ?? $request->user()?->id,
                'action' => 'impersonate-stop', 'subject_type' => 'clients',
                'subject_id' => $marker['client_id'] ?? null, 'label' => 'Impersonation ended', 'ip' => $request->ip()]);
        }

        return redirect()->route($request->user() ? 'erp.dashboard' : 'portal.login');
    }

    private function reauth(Request $request, string $word): void
    {
        $request->validate([
            'password' => 'required|string',
            'confirm' => 'required|string',
        ]);
        if (! Hash::check((string) $request->input('password'), $request->user()->password)) {
            throw ValidationException::withMessages(['password' => [tr('كلمة المرور غير صحيحة', 'Incorrect password')]]);
        }
        if (strtoupper(trim((string) $request->input('confirm'))) !== $word) {
            throw ValidationException::withMessages(['confirm' => [tr('اكتب كلمة التأكيد للمتابعة', 'Type the confirmation word to continue')." ($word)"]]);
        }
    }

    private function audit(Request $request, string $action, ?string $subject, string $label, $subjectId = null): void
    {
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => $action,
            'subject_type' => $subject, 'subject_id' => $subjectId, 'label' => $label, 'ip' => $request->ip()]);
    }
}
