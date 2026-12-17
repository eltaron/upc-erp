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
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** System tools used by ERP ▸ Settings / CMS / Clients (server-side replacements of the old browser tools). */
class SystemController extends Controller
{
    /** Row counts per collection + uploads size (Settings ▸ Data) */
    public function stats(Request $request): JsonResponse
    {
        $this->authorizeModule($request, 'settings', 'cms-media');
        $counts = collect(Registry::all())->map(fn ($d) => $d['model']::query()->count());
        $files = collect(Storage::disk('public')->allFiles('uploads'));

        return response()->json([
            'tables' => $counts,
            'records' => $counts->sum(),
            'uploads' => ['files' => $files->count(), 'bytes' => $files->sum(fn ($f) => Storage::disk('public')->size($f))],
            'app' => ['laravel' => app()->version(), 'php' => PHP_VERSION, 'env' => app()->environment()],
        ]);
    }

    /** Full JSON export of every collection (UI record shape) + settings */
    public function backup(Request $request): StreamedResponse
    {
        $this->authorizeModule($request, 'settings');
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'backup', 'label' => 'JSON export', 'ip' => $request->ip()]);

        return response()->streamDownload(function () {
            echo '{"app":"upc-platform","version":2,"exportedAt":"'.now()->toIso8601String().'","data":{';
            $first = true;
            foreach (Registry::SETTINGS as $key) {
                echo ($first ? '' : ',').json_encode($key).':'.json_encode(SettingsBridge::get($key), JSON_UNESCAPED_UNICODE);
                $first = false;
            }
            foreach (array_keys(Registry::all()) as $res) {
                $map = ResourceMapper::for($res);
                $rows = $map->def()['model']::query()->with(array_column($map->def()['nested'] ?? [], 0))->get()->map(fn ($m) => $map->toUi($m));
                echo ','.json_encode($res).':'.json_encode($rows, JSON_UNESCAPED_UNICODE);
            }
            echo '}}';
        }, 'upc-backup-'.now()->format('Y-m-d-His').'.json', ['Content-Type' => 'application/json']);
    }

    /** Restore website content (CMS) to the brochure defaults */
    public function resetSite(Request $request): JsonResponse
    {
        $this->authorizeModule($request, 'cms-settings');
        (new SiteContentSeeder)->run();
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'reset', 'subject_type' => 'settings', 'label' => 'Website content restored to defaults', 'ip' => $request->ip()]);

        return response()->json(['ok' => true]);
    }

    public function clearCache(Request $request): JsonResponse
    {
        $this->authorizeModule($request, 'settings');
        Artisan::call('optimize:clear');
        if (app()->isProduction()) {
            Artisan::call('optimize');
        }

        return response()->json(['ok' => true]);
    }

    /** Staff opens the client portal AS a client (read what the client sees). Logged. */
    public function impersonate(Request $request, Client $client): RedirectResponse
    {
        $this->authorizeModule($request, 'clients', 'projects');
        abort_unless($client->portal_access && $client->status === 'active', 422, tr('هذا العميل لا يملك دخولاً للبوابة', 'This client has no portal access'));

        // Sign the client in WITHOUT regenerating the shared session (login() would migrate it and
        // invalidate the CSRF token of the staff member's open ERP tabs).
        $request->session()->put(Auth::guard('client')->getName(), $client->getAuthIdentifier());
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'impersonate', 'subject_type' => 'clients', 'subject_id' => $client->id, 'label' => $client->name, 'ip' => $request->ip()]);

        $target = $request->query('to');

        return redirect()->to(url('portal/'.(is_string($target) && preg_match('#^[a-z\-]+(\?id=\d+)?$#', $target) ? $target : '')));
    }

    private function authorizeModule(Request $request, string ...$modules): void
    {
        abort_unless(collect($modules)->contains(fn ($m) => $request->user()->canAccess($m)), 403);
    }
}
