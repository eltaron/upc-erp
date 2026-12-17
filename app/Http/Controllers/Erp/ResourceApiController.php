<?php

namespace App\Http\Controllers\Erp;

use App\Erp\Autofill;
use App\Erp\ResourceMapper;
use App\Erp\SettingsBridge;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ONE JSON API for every ERP collection (definitions in App\Erp\Registry).
 * It is what the browser-side UPC.store talks to in server mode.
 */
class ResourceApiController extends Controller
{
    public function index(Request $request, string $resource): JsonResponse
    {
        if (SettingsBridge::isSettings($resource)) {
            return response()->json(SettingsBridge::get($resource));
        }
        $map = $this->mapper($resource);
        abort_unless($map->canRead($request->user()), 403);

        $def = $map->def();
        $q = $def['model']::query()->with(array_merge($def['with'] ?? [], array_column($def['nested'] ?? [], 0)));
        if ($order = $def['order'] ?? null) {
            $q->orderBy($order[0], $order[1]);
        }

        $limited = $def['limited'] ?? null;
        $fields = $limited && ! collect($limited['full'])->contains(fn ($m) => $request->user()->canAccess($m)) ? $limited['fields'] : null;

        return response()->json($q->get()->map(fn ($m) => $fields ? Arr::only($map->toUi($m), $fields) : $map->toUi($m))->values());
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $map = $this->writable($request, $resource);
        $class = $map->def()['model'];
        $model = new $class;

        $saved = $this->safely(fn () => DB::transaction(function () use ($map, $model, $request) {
            $nested = $map->fill($model, $request->except(['_token']));
            if (Schema::hasColumn($model->getTable(), 'sort') && ! $model->sort) {
                $model->sort = 0;
            }
            Autofill::apply($model);
            $model->save();
            $map->syncNested($model, $nested);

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

        $saved = $this->safely(fn () => DB::transaction(function () use ($map, $model, $request) {
            $nested = $map->fill($model, $request->except(['_token']));
            Autofill::apply($model);
            $model->save();
            $map->syncNested($model, $nested);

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
        $ids = (array) $request->input('ids', []);
        $n = $map->def()['model']::query()->whereIn($map->keyColumn(), $ids)->delete();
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
            foreach (array_values((array) $request->input('ids', [])) as $i => $id) {
                $class::query()->where($map->keyColumn(), $id)->update(['sort' => $i]);
            }
        });

        return response()->json(['ok' => true]);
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

    private function mapper(string $resource): ResourceMapper
    {
        return ResourceMapper::for($resource) ?? abort(404, "Unknown resource [$resource]");
    }

    private function writable(Request $request, string $resource): ResourceMapper
    {
        $map = $this->mapper($resource);
        abort_unless($map->canWrite($request->user()), 403, tr('لا تملك صلاحية التعديل', 'You are not allowed to modify this data'));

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
