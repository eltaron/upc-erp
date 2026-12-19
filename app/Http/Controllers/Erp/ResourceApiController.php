<?php

namespace App\Http\Controllers\Erp;

use App\Erp\Autofill;
use App\Erp\ResourceMapper;
use App\Erp\SettingsBridge;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Saas\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * ONE JSON API for every ERP collection (definitions in App\Erp\Registry).
 * It is what the browser-side UPC.store talks to in server mode.
 */
class ResourceApiController extends Controller
{
    public function index(Request $request, string $resource): JsonResponse
    {
        if (SettingsBridge::isSettings($resource)) {
            // Settings are tenant-scoped; reading them needs a settings module
            // (company holds bank/VAT details, the rest is CMS identity).
            $module = $resource === 'company' ? 'settings' : 'cms-settings';
            abort_unless($request->user()->canAccess($module)
                || ($resource === 'company' && $request->user()->canAccess('finance')), 403);

            return response()->json(SettingsBridge::get($resource));
        }
        $map = $this->mapper($resource);
        abort_unless($map->canRead($request->user()), 403);
        $this->guardEntitlement($map);

        $def = $map->def();
        $q = $def['model']::query()->with(array_merge($def['with'] ?? [], array_column($def['nested'] ?? [], 0)));
        if ($order = $def['order'] ?? null) {
            $q->orderBy($order[0], $order[1]);
        }

        if ($resource === 'notifications' && ! $request->user()->isPlatformAdmin()) {
            $q->where(fn ($w) => $w->where('user_id', $request->user()->id)
                ->orWhere('role_slug', $request->user()->role?->slug));
        }
        $limited = $def['limited'] ?? null;
        $fields = $limited && ! collect($limited['full'])->contains(fn ($m) => $request->user()->canAccess($m)) ? $limited['fields'] : null;

        $toUi = fn ($m) => $fields ? Arr::only($map->toUi($m), $fields) : $map->toUi($m);

        // Opt-in pagination (?per_page=50&page=2) — without it the legacy
        // plain-array response the current JS expects is unchanged.
        if ($request->hasAny(['per_page', 'page'])) {
            $perPage = max(1, min(500, (int) $request->input('per_page', 50)));
            $page = $q->paginate($perPage);
            $map->prepare($page->items());
            return response()->json([
                'data' => collect($page->items())->map($toUi)->values(),
                'meta' => [
                    'current_page' => $page->currentPage(),
                    'per_page' => $page->perPage(),
                    'total' => $page->total(),
                    'last_page' => $page->lastPage(),
                ],
            ]);
        }

        $cap = (int) config('upc.collection_cap', 2000);
        $rows = $q->limit($cap + 1)->get();
        $map->prepare($rows);
        return response()->json($rows->take($cap)->map($toUi)->values())
            ->header('X-Collection-Cap', (string) $cap)
            ->header('X-Collection-Truncated', $rows->count() > $cap ? '1' : '0');
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $map = $this->writable($request, $resource);
        $this->guardQuota($request, $resource);
        $this->guardSeat($request, $resource);
        $class = $map->def()['model'];
        $model = new $class;

        $password = $this->extractPassword($request, $resource, true);
        $saved = $this->safely(fn () => DB::transaction(function () use ($map, $model, $request, $password) {
            $nested = $map->fill($model, $request->except(['_token', 'password']), $request->user());
            if ($password) {
                $model->password = $password;
            }
            if (Schema::hasColumn($model->getTable(), 'sort') && ! $model->sort) {
                $model->sort = 0;
            }
            Autofill::apply($model);
            $this->validateRequired($model);
            $model->save();
            $map->syncNested($model, $nested, $request->user());
            if (array_key_exists('items', $nested) && method_exists($model, 'recomputeFromItems')) {
                $model->recomputeFromItems();
            }

            return $model->fresh();
        }));
        $this->log($request, 'create', $resource, $saved);

        return response()->json($map->toUi($saved), 201);
    }

    public function update(Request $request, string $resource, string $id): JsonResponse
    {
        if (SettingsBridge::isSettings($resource)) {
            abort_unless($request->user()->canAccess($resource === 'company' ? 'settings' : 'cms-settings'), 403);
            $value = SettingsBridge::put($resource, $request->input('value'));
            $this->log($request, 'update', $resource, null, $resource);

            return response()->json($value);
        }
        $map = $this->writable($request, $resource);
        $model = $this->find($map, $id);
        $this->guardSeat($request, $resource, $model);

        $password = $this->extractPassword($request, $resource, false);
        $saved = $this->safely(fn () => DB::transaction(function () use ($map, $model, $request, $password, $resource) {
            $nested = $map->fill($model, $request->except(['_token', 'password']), $request->user());
            if ($password) {
                $model->password = $password;
                if (Schema::hasColumn($model->getTable(), 'session_version')) {
                    $model->session_version = (int) $model->session_version + 1;
                }
            }
            if ($resource === 'clients' && $model->isDirty('portal_access') && ! $model->portal_access
                && Schema::hasColumn($model->getTable(), 'session_version')) {
                $model->session_version = (int) $model->session_version + 1;
            }
            Autofill::apply($model);
            $this->validateRequired($model);
            $model->save();
            $map->syncNested($model, $nested, $request->user());
            if (array_key_exists('items', $nested) && method_exists($model, 'recomputeFromItems')) {
                $model->recomputeFromItems();
            }

            return $model->fresh();
        }));
        $this->log($request, 'update', $resource, $saved);

        return response()->json($map->toUi($saved));
    }

    public function destroy(Request $request, string $resource, string $id): JsonResponse
    {
        $map = $this->writable($request, $resource);
        $model = $this->find($map, $id);
        $this->log($request, 'delete', $resource, $model);
        $this->safely(function () use ($model) {
            $model->delete();

            return $model;
        });

        return response()->json(['ok' => true]);
    }

    public function bulkDestroy(Request $request, string $resource): JsonResponse
    {
        $map = $this->writable($request, $resource);
        $ids = array_slice((array) $request->input('ids', []), 0, 1000);
        // Line items: remember parents so header totals recompute after bulk delete
        $itemParents = ['quotationItems' => ['quotation_id', \App\Models\Quotation::class],
            'invoiceItems' => ['invoice_id', \App\Models\Invoice::class],
            'purchaseOrderItems' => ['purchase_order_id', \App\Models\PurchaseOrder::class]][$resource] ?? null;
        $parentIds = $itemParents
            ? $map->def()['model']::query()->whereIn($map->keyColumn(), $ids)->pluck($itemParents[0])->unique()
            : collect();
        $n = $map->def()['model']::query()->whereIn($map->keyColumn(), $ids)->delete();
        foreach ($parentIds as $pid) {
            $itemParents[1]::withoutTenantScope()->find($pid)?->recomputeFromItems();
        }
        $this->log($request, 'delete', $resource, null, $n.' records');

        return response()->json(['deleted' => $n]);
    }

    /** Persist a new order (drag & drop) for collections with a `sort` column. */
    public function order(Request $request, string $resource): JsonResponse
    {
        $map = $this->writable($request, $resource);
        $class = $map->def()['model'];
        abort_unless(Schema::hasColumn((new $class)->getTable(), 'sort'), 422);
        DB::transaction(function () use ($request, $class, $map) {
            foreach (array_values(array_slice((array) $request->input('ids', []), 0, 1000)) as $i => $id) {
                $class::query()->where($map->keyColumn(), $id)->update(['sort' => $i]);
            }
        });

        return response()->json(['ok' => true]);
    }


    /** Dedicated validated password flow for users/clients (never via generic fill). */
    private function extractPassword(Request $request, string $resource, bool $creating): ?string
    {
        if (! $request->filled('password')) {
            if ($creating && in_array($resource, ['users', 'clients'], true)
                && ($resource === 'users' || $request->boolean('portal'))) {
                // Portal clients / staff need a password; generated when omitted on create
                // is handled by returning a strong generated one only for clients with portal.
                if ($resource === 'clients') {
                    return \Illuminate\Support\Str::password(16);
                }
                throw ValidationException::withMessages(['password' => ['A password is required']]);
            }
            return null;
        }
        abort_unless(in_array($resource, ['users', 'clients'], true), 422, 'Password cannot be set on this resource');
        $request->validate(['password' => [Password::min(10)->mixedCase()->numbers()]]);
        return (string) $request->input('password');
    }

    /** Required string-ish columns must be present after Autofill defaults. */
    private function validateRequired(Model $model): void
    {
        $errors = [];
        foreach (Schema::getColumns($model->getTable()) as $col) {
            $name = $col['name'];
            if (($col['nullable'] ?? true) || ($col['default'] ?? null) !== null || ($col['auto_increment'] ?? false)
                || in_array($name, ['id','tenant_id','meta','created_at','updated_at','sort','password'], true)) {
                continue;
            }
            $v = $model->getAttribute($name);
            if ($v === null || $v === '') {
                $errors[\Illuminate\Support\Str::camel($name)] = ['This field is required'];
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Run a write and turn database errors into a clear 422 message (in the user's language)
     * instead of a raw SQL error. The full error is logged.
     */
    private function safely(callable $write): Model
    {
        try {
            return $write();
        } catch (QueryException $e) {
            report($e);
            $code = $e->errorInfo[1] ?? 0;
            preg_match("/(?:column|for key|Column) '?`?([a-z_.]+)/i", $e->getMessage(), $m);
            $field = str_replace('_', ' ', last(explode('.', $m[1] ?? '')));
            $message = match ((int) $code) {
                1048, 1364 => tr("حقل \"$field\" مطلوب", "The \"$field\" field is required"),
                1062 => tr('هذه القيمة مستخدمة من قبل (مكررة)', 'This value already exists (duplicate)'),
                1451 => tr('لا يمكن الحذف: السجل مرتبط بسجلات أخرى', 'Cannot delete: the record is linked to other records'),
                1452 => tr('السجل المرتبط غير موجود', 'The linked record does not exist'),
                1265, 1292, 1366 => tr("قيمة غير صالحة في \"$field\"", "Invalid value for \"$field\""),
                1406 => tr("النص طويل جداً في \"$field\"", "Text too long for \"$field\""),
                default => tr('تعذّر حفظ البيانات', 'The data could not be saved'),
            };
            throw new HttpResponseException(response()->json(['message' => $message], 422));
        }
    }

    /* ---------------------------------------------------------------- */

    /** SaaS plan gating: module must be included in the tenant's plan. */
    private function guardEntitlement(ResourceMapper $map): void
    {
        $tenant = app(TenantContext::class)->get();
        if ($tenant && ! $tenant->entitledTo($map->def()['module'])) {
            abort(403, tr('هذه الوحدة غير مشمولة في خطة الاشتراك الحالية', 'This module is not included in your current plan'));
        }
    }

    /** Plan quota enforcement on create (users/clients/projects/units). */
    private function guardQuota(Request $request, string $resource): void
    {
        $tenant = app(TenantContext::class)->get();
        if (! $tenant) {
            return;
        }
        // Sprint 22: storage quota gates new media uploads.
        if ($resource === 'media') {
            \App\Saas\QuotaService::guard($tenant, 'storage_mb');

            return;
        }
        $key = \App\Saas\QuotaService::RESOURCE_KEYS[$resource] ?? null;
        if (! $key) {
            return;
        }
        if ($key === 'clients' && ! filter_var($request->input('portal', $request->input('portal_access', false)), FILTER_VALIDATE_BOOLEAN)) {
            return; // quota counts portal clients only
        }
        \App\Saas\QuotaService::guard($tenant, $key);
    }

    /**
     * Sprint 22 role-seat enforcement on ERP user create / role change.
     * Runs after the plan user quota; both must pass.
     */
    private function guardSeat(Request $request, string $resource, ?Model $existing = null): void
    {
        if ($resource !== 'users') {
            return;
        }
        $tenant = app(TenantContext::class)->get();
        if (! $tenant) {
            return;
        }
        // Only a create, or an update that actually asks for a role, can
        // consume a new seat; profile-only edits never trip the guard.
        if ($existing && ! $request->hasAny(['role', 'role_id'])) {
            return;
        }
        $seatType = \App\Saas\SeatService::seatTypeForPayload(
            $tenant, $request->only(['role', 'role_id']), $existing);
        \App\Saas\SeatService::guard($tenant, $seatType, $existing?->getKey());
    }

    private function mapper(string $resource): ResourceMapper
    {
        return ResourceMapper::for($resource) ?? abort(404, "Unknown resource [$resource]");
    }

    private function writable(Request $request, string $resource): ResourceMapper
    {
        $map = $this->mapper($resource);
        abort_unless($map->canWrite($request->user()), 403, tr('لا تملك صلاحية التعديل', 'You are not allowed to modify this data'));
        $this->guardEntitlement($map);

        return $map;
    }

    private function find(ResourceMapper $map, string $id): Model
    {
        return $map->def()['model']::query()->where($map->keyColumn(), $id)->firstOrFail();
    }

    private function log(Request $request, string $action, string $resource, ?Model $model, ?string $label = null): void
    {
        if ($resource === 'notifications') {
            return;
        }
        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'subject_type' => $resource,
            'subject_id' => $model?->getKey(),
            'label' => $label ?? $this->labelOf($model),
            'ip' => $request->ip(),
        ]);
    }

    private function labelOf(?Model $m): ?string
    {
        if (! $m) {
            return null;
        }
        foreach (['number', 'code', 'title', 'name', 'subject'] as $attr) {
            $v = $m->getAttribute($attr);
            if ($v) {
                return is_array($v) ? loc($v) : (string) $v;
            }
        }

        return (string) $m->getKey();
    }
}
