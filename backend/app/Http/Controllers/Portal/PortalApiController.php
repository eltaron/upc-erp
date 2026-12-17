<?php

namespace App\Http\Controllers\Portal;

use App\Erp\ResourceMapper;
use App\Erp\SettingsBridge;
use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Client;
use App\Models\ClientRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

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
            'documents' => fn (Builder $q, Client $c) => $q->where('shared', true)->where(fn ($w) => $w->where('client_id', $c->id)->orWhereNull('client_id')),
            'clientRequests' => fn (Builder $q, Client $c) => $q->where('client_id', $c->id),
            'clients' => fn (Builder $q, Client $c) => $q->whereKey($c->id),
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
        $rows = $q->get()->map(fn ($m) => $map->toUi($m));
        if ($resource === 'users') {
            $rows = $rows->map(fn ($u) => Arr::only($u, ['id', 'name', 'email', 'phone', 'role']));
        }

        return response()->json($rows->values());
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $client = $this->client($request);

        if ($resource === 'notifications') {   // alert the staff (e.g. "transfer notice")
            $n = AppNotification::create([
                'icon' => $request->input('icon', 'fa-solid fa-headset'),
                'title' => (array) $request->input('title') ?: ['ar' => 'تنبيه من بوابة العملاء', 'en' => 'Client portal alert'],
                'link' => $request->input('link'),
                'role_slug' => $request->input('to') ?: 'manager',
            ]);

            return response()->json(['id' => $n->id], 201);
        }

        abort_unless($resource === 'clientRequests', 403);
        $data = $request->validate([
            'type' => 'required|in:change,maintenance,inquiry,complaint,quote',
            'subject' => 'required|string|max:200',
            'body' => 'nullable|string|max:5000',
            'priority' => 'nullable|in:low,medium,high',
            'jobId' => 'nullable|integer',
        ]);
        if (! empty($data['jobId'])) {
            abort_unless($client->projects()->whereKey($data['jobId'])->exists(), 403);
        }
        $map = ResourceMapper::for('clientRequests');
        $req = new ClientRequest;
        $map->fill($req, Arr::except($request->all(), ['id', 'status', 'clientId', 'number', 'replies']));
        $req->client_id = $client->id;
        $req->status = 'open';
        $req->number = 'REQ-'.(1000 + ClientRequest::max('id') + 1);
        $req->save();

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
                $request->validate(['password' => 'string|min:8']);
                $client->password = $request->input('password');
            }
            $data = $request->validate([
                'name' => 'sometimes|string|max:150', 'nameAr' => 'sometimes|nullable|string|max:150', 'contact' => 'sometimes|nullable|string|max:150',
                'phone' => 'sometimes|nullable|string|max:40', 'city' => 'sometimes|nullable|string|max:80',
                'email' => 'sometimes|email|unique:clients,email,'.$client->id,
            ]);
            ResourceMapper::for('clients')->fill($client, $data);
            $client->save();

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

    private function client(Request $request): Client
    {
        return $request->user('client');
    }
}
