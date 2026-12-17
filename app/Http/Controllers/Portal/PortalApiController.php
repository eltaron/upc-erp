<?php

namespace App\Http\Controllers\Portal;

use App\Erp\ResourceMapper;
use App\Erp\SettingsBridge;
use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Client;
use App\Models\ClientRequest;
use App\Models\ActivityLog;
use App\Models\Document;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Client-portal API. Same UI record shape as the ERP API (ResourceMapper),
 * but EVERY query is scoped to the signed-in client and writes are limited to:
 * raising/replying to requests, editing the own profile, and staff alerts.
 */
class PortalApiController extends Controller
{
    /** resource => fn(Builder, Client) scoping the rows the client may see */
    private function scopes(): array
    {
        return [
            'jobs' => fn (Builder $q, Client $c) => $q->where('client_id', $c->id),
            'invoices' => fn (Builder $q, Client $c) => $q->where('client_id', $c->id)->where('status', '!=', 'draft'),
            'payments' => fn (Builder $q, Client $c) => $q->where('client_id', $c->id),
            'documents' => fn (Builder $q, Client $c) => $q->where('shared', true)->where(fn ($w) => $w->where('client_id', $c->id)->orWhere('shared_all', true)),
            'clientRequests' => fn (Builder $q, Client $c) => $q->where('client_id', $c->id),
            'clients' => fn (Builder $q, Client $c) => $q->whereKey($c->id),
            // Real estate: buyer/tenant sees only own units, sales, installments, leases
            'units' => fn (Builder $q, Client $c) => $q->where(fn ($w) => $w
                ->whereHas('saleContracts', fn ($s) => $s->where('client_id', $c->id))
                ->orWhereHas('leases', fn ($s) => $s->where('client_id', $c->id))
                ->orWhereHas('reservations', fn ($s) => $s->where('client_id', $c->id)->where('status', 'active'))),
            'reservations' => fn (Builder $q, Client $c) => $q->where('client_id', $c->id),
            'saleContracts' => fn (Builder $q, Client $c) => $q->where('client_id', $c->id)->where('status', '!=', 'cancelled'),
            'installmentSchedules' => fn (Builder $q, Client $c) => $q->whereHas('saleContract', fn ($s) => $s->where('client_id', $c->id)),
            'installmentPayments' => fn (Builder $q, Client $c) => $q->whereHas('saleContract', fn ($s) => $s->where('client_id', $c->id)),
            'leases' => fn (Builder $q, Client $c) => $q->where('client_id', $c->id),
            // Portal notifications: only rows addressed to this client (staff rows have client_id null)
            'notifications' => fn (Builder $q, Client $c) => $q->where('client_id', $c->id),
            // project managers/engineers of the client's projects (contact card)
            'users' => fn (Builder $q, Client $c) => $q->whereIn('id', $c->projects()->get(['manager_id', 'engineer_id'])->flatMap(fn ($p) => [$p->manager_id, $p->engineer_id])->filter()),
        ];
    }

    public function index(Request $request, string $resource): JsonResponse
    {
        if (in_array($resource, ['settings', 'company'], true)) {
            $value = SettingsBridge::get($resource);

            return response()->json($resource === 'company' ? Arr::only((array) $value, ['bank', 'iban', 'vatNo', 'currency', 'vatRate']) : $value);
        }
        $scope = $this->scopes()[$resource] ?? abort(404);
        $map = ResourceMapper::for($resource);
        $def = $map->def();
        $q = $def['model']::query()->with(array_column($def['nested'] ?? [], 0));
        $scope($q, $this->client($request));
        if ($order = $def['order'] ?? null) {
            $q->orderBy($order[0], $order[1]);
        }
        $rows = $q->limit(2000)->get();
        $map->prepare($rows);
        $rows = $rows->map(fn ($m) => $map->toUi($m));
        if ($resource === 'users') {
            $rows = $rows->map(fn ($u) => Arr::only($u, ['id', 'name', 'email', 'phone', 'role']));
        }
        if ($resource === 'jobs') {
            $rows = $rows->map(fn ($u) => Arr::except($u, ['cost', 'manager', 'engineer']));
        }
        if ($resource === 'documents') {
            $rows = $rows->map(fn ($u) => Arr::except($u, ['clientId', 'sharedAll']));
        }

        return response()->json($rows->values());
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $client = $this->client($request);

        if ($resource === 'notifications') {   // alert the staff (e.g. "transfer notice")
            $data = $request->validate([
                'icon' => 'nullable|string|max:60|regex:/^[a-z0-9 \-]+$/',
                'title' => 'nullable|array',
                'title.ar' => 'nullable|string|max:200',
                'title.en' => 'nullable|string|max:200',
                'link' => 'nullable|string|max:200|regex:#^/?(erp|portal)/[a-z0-9\-/]*(\?id=\d+)?$#',
                'to' => 'nullable|in:manager,admin',
            ]);
            $title = array_filter($data['title'] ?? []);
            $n = AppNotification::create([
                'tenant_id' => $client->tenant_id,
                'icon' => $data['icon'] ?? 'fa-solid fa-headset',
                'title' => $title ?: ['ar' => 'تنبيه من بوابة العملاء: '.$client->displayName(),
                    'en' => 'Client portal alert: '.$client->displayName()],
                'link' => $data['link'] ?? null,
                'role_slug' => $data['to'] ?? 'manager',
            ]);
            $this->audit($request, 'portal-notification', 'notifications', $n->id);

            return response()->json(['id' => $n->id], 201);
        }

        abort_unless($resource === 'clientRequests', 403);
        $data = $request->validate([
            'type' => 'required|in:change,maintenance,inquiry,complaint,quote',
            'subject' => 'required|string|max:200',
            'body' => 'nullable|string|max:5000',
            'priority' => 'nullable|in:low,medium,high',
            'jobId' => 'nullable|integer',
            'projectId' => 'nullable|integer',
            'project_id' => 'nullable|integer',
        ]);
        $jobId = $data['jobId'] ?? $data['projectId'] ?? $data['project_id'] ?? null;
        if (! empty($jobId)) {
            abort_unless($client->projects()->whereKey($jobId)->exists(), 403);
        }
        $map = ResourceMapper::for('clientRequests');
        $req = new ClientRequest;
        $map->fill($req, array_filter([
            'type' => $data['type'], 'subject' => $data['subject'],
            'body' => $data['body'] ?? null, 'priority' => $data['priority'] ?? null,
            'jobId' => $jobId,
        ], fn ($v) => $v !== null), $client);
        $req->client_id = $client->id;
        $req->tenant_id = $client->tenant_id;
        $req->status = 'open';
        $req->number = 'REQ-'.(1000 + ClientRequest::withoutTenantScope()->max('id') + 1);
        $req->save();
        $this->audit($request, 'portal-request-create', 'clientRequests', $req->id);

        return response()->json($map->toUi($req->fresh('replies')), 201);
    }

    public function update(Request $request, string $resource, string $id): JsonResponse
    {
        $client = $this->client($request);

        if ($resource === 'clients') {
            abort_unless((int) $id === $client->id, 403);
            if ($request->filled('password')) {
                if (! Hash::check((string) $request->input('currentPassword'), $client->password)) {
                    throw ValidationException::withMessages(['currentPassword' => tr('كلمة المرور الحالية غير صحيحة', 'Current password is incorrect')]);
                }
                $request->validate(['password' => [\Illuminate\Validation\Rules\Password::min(10)->mixedCase()->numbers()]]);
                $client->password = $request->input('password');
                $client->session_version = (int) ($client->session_version ?? 1) + 1;
            }
            $data = $request->validate([
                'name' => 'sometimes|string|max:150', 'nameAr' => 'sometimes|nullable|string|max:150', 'contact' => 'sometimes|nullable|string|max:150',
                'phone' => 'sometimes|nullable|string|max:40', 'city' => 'sometimes|nullable|string|max:80',
                'email' => 'sometimes|email|unique:clients,email,'.$client->id,
            ]);
            ResourceMapper::for('clients')->fill($client, $data, $client);
            $client->save();
            $request->session()->put('auth_session_version_client', (int) $client->session_version);
            $this->audit($request, 'portal-profile-update', 'clients', $client->id);

            return response()->json(ResourceMapper::for('clients')->toUi($client->fresh()));
        }

        abort_unless($resource === 'clientRequests', 403);
        $req = $client->requests()->findOrFail($id);
        // the client may add replies and open/close the request — nothing else
        if ($request->has('status')) {
            $req->status = in_array($request->input('status'), ['open', 'closed'], true) ? $request->input('status') : $req->status;
            $req->save();
        }
        if ($request->has('replies')) {
            $existing = $req->replies()->count();
            foreach (array_slice((array) $request->input('replies'), $existing) as $r) {
                if (($r['by'] ?? 'client') !== 'client' || empty($r['text'])) {
                    continue;
                }
                $req->replies()->create(['author_type' => 'client', 'author_name' => $client->displayName(), 'body' => mb_substr((string) $r['text'], 0, 5000)]);
                if ($req->status === 'closed') {
                    $req->update(['status' => 'open']);
                }
            }
        }

        return response()->json(ResourceMapper::for('clientRequests')->toUi($req->fresh('replies')));
    }

    /** Portal notifications list + unread count for the signed-in client. */
    public function notifications(Request $request): JsonResponse
    {
        $rows = AppNotification::where('client_id', $this->client($request)->id)->latest()->limit(100)->get();

        return response()->json([
            'unread' => $rows->whereNull('read_at')->count(),
            'data' => $rows->map(fn ($n) => [
                'id' => $n->id, 'icon' => $n->icon ?: 'fa-solid fa-bell', 'title' => $n->title,
                'link' => $n->link, 'read' => $n->read_at !== null,
                'date' => $n->created_at?->toDateTimeString(),
            ])->values(),
        ]);
    }

    public function markNotificationRead(Request $request, int $id): JsonResponse
    {
        $n = AppNotification::where('client_id', $this->client($request)->id)->findOrFail($id);
        $n->forceFill(['read_at' => now()])->save();

        return response()->json(['ok' => true,
            'unread' => AppNotification::where('client_id', $this->client($request)->id)->whereNull('read_at')->count()]);
    }

    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $marked = AppNotification::where('client_id', $this->client($request)->id)
            ->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['ok' => true, 'marked' => $marked, 'unread' => 0]);
    }

    /** Status timeline for one of the client's own requests. */
    public function requestTimeline(Request $request, int $id): JsonResponse
    {
        $req = $this->client($request)->requests()->with('replies')->findOrFail($id);
        $events = [[
            'type' => 'created', 'status' => 'open', 'by' => 'client',
            'label' => ['ar' => 'تم إنشاء الطلب', 'en' => 'Request created'],
            'at' => $req->created_at?->toDateTimeString(),
        ]];
        foreach ($req->replies as $r) {
            $events[] = [
                'type' => 'reply', 'status' => null, 'by' => $r->author_type,
                'label' => $r->author_type === 'client'
                    ? ['ar' => 'ردّك على الطلب', 'en' => 'Your reply']
                    : ['ar' => 'رد من فريق الشركة', 'en' => 'Reply from the company team'],
                'text' => $r->body, 'at' => $r->created_at?->toDateTimeString(),
            ];
        }
        $events[] = [
            'type' => 'status', 'status' => $req->status, 'by' => 'system',
            'label' => ['ar' => 'الحالة الحالية', 'en' => 'Current status'],
            'at' => $req->updated_at?->toDateTimeString(),
        ];

        return response()->json([
            'requestId' => $req->id, 'number' => $req->number, 'status' => $req->status,
            'timeline' => $events,
        ]);
    }

    /**
     * Scoped document download: shared documents addressed to this client or
     * shared with everyone (client_id null). Files may live on the public
     * disk (uploads) or under public/ (seeded demo paths); traversal is rejected.
     */
    public function downloadDocument(Request $request, int $id): BinaryFileResponse
    {
        $client = $this->client($request);
        $doc = Document::where('shared', true)
            ->where(fn ($w) => $w->where('client_id', $client->id)->orWhere('shared_all', true))
            ->findOrFail($id);
        $this->audit($request, 'portal-document-download', 'documents', $doc->id);
        abort_unless($doc->path, 404);
        $path = ltrim(str_replace('\\', '/', (string) $doc->path), '/');
        abort_if(str_contains($path, '..'), 404);
        if (str_starts_with($path, 'private:')) {
            $rel = substr($path, strlen('private:'));
            abort_if(str_contains($rel, '..') || ! Storage::disk('local')->exists($rel), 404);
            return response()->download(Storage::disk('local')->path($rel), basename($rel),
                ['X-Content-Type-Options' => 'nosniff']);
        }
        $path = preg_replace('#^erp/files/#', '', $path);
        $candidates = [
            Storage::disk('local')->path($path),
            Storage::disk('public')->path($path),
            public_path($path),
            public_path('storage/'.$path),
        ];
        foreach ($candidates as $file) {
            if (is_file($file)) {
                return response()->download($file, basename($file));
            }
        }
        abort(404);
    }

    /** Buyer statement for one of the client's own sale contracts. */
    public function statement(Request $request, int $id): JsonResponse
    {
        $sale = $this->client($request)->saleContracts()->with('unit')->findOrFail($id);

        return response()->json($sale->statement());
    }

    private function audit(Request $request, string $action, string $subject, $subjectId): void
    {
        ActivityLog::create(['client_id' => $this->client($request)->id,
            'tenant_id' => $this->client($request)->tenant_id,
            'action' => $action, 'subject_type' => $subject, 'subject_id' => $subjectId,
            'label' => $this->client($request)->displayName(), 'ip' => $request->ip()]);
    }

    private function client(Request $request): Client
    {
        return $request->user('client');
    }
}
