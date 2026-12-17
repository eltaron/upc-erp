<?php

namespace App\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Converts between database rows and the UI record shape used by UPC.store.
 *  toUi()   : model → array (translations as {ar,en}, dates as Y-m-d, meta merged in)
 *  fill()   : UI array → model attributes (+ nested children, uploads, lookups)
 */
class ResourceMapper
{
    /** Accepted upload MIME types → extension (anything else is rejected) */
    private const UPLOAD_TYPES = [
        'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/jpg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'application/pdf' => 'pdf',
        'application/msword' => 'doc', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/acad' => 'dwg', 'image/vnd.dwg' => 'dwg',
    ];

    private array $columns;

    public function __construct(private readonly string $resource, private readonly array $def)
    {
        $model = new $def['model'];
        $this->columns = Schema::getColumnListing($model->getTable());
    }

    public static function for(string $resource): ?self
    {
        $def = Registry::get($resource);

        return $def ? new self($resource, $def) : null;
    }

    public function def(): array
    {
        return $this->def;
    }

    public function keyColumn(): string
    {
        return $this->def['key'] ?? 'id';
    }

    /* ------------------------------------------------------------ read */

    public function toUi(Model $m): array
    {
        $map = $this->def['map'] ?? [];
        $colToUi = array_flip($map);
        $hidden = array_merge($this->def['hidden'] ?? [], ['meta', 'remember_token']);
        $translatable = property_exists($m, 'translatable') ? $m->translatable : [];
        $lookups = $this->def['lookups'] ?? [];
        $lookupCols = array_column($lookups, 0);
        $out = [];

        foreach ($this->columns as $col) {
            if (in_array($col, $hidden, true) || in_array($col, $lookupCols, true)) {
                continue;
            }
            $ui = $colToUi[$col] ?? ($col === $this->keyColumn() ? 'id' : Str::camel($col));
            if (! isset($colToUi[$col]) && isset($map[$ui])) {
                continue;   // UI name already taken by a mapped column (e.g. equipment.qty → qty_label)
            }
            if ($col === 'id' && $this->keyColumn() !== 'id') {
                $ui = '_pk';
            }
            $out[$ui] = $this->exportValue($m, $col, $translatable);
        }

        foreach ($this->def['nullAs'] ?? [] as $ui => $keyword) {
            $out[$ui] ??= $keyword;   // e.g. attendance: project_id NULL → site 'office'
        }

        foreach ($lookups as $ui => [$col, $class, $match]) {
            $out[$ui] = $m->{$col} ? $class::query()->whereKey($m->{$col})->value($match) : null;
        }

        foreach ($this->def['nested'] ?? [] as $ui => [$relation, $fields]) {
            $out[$ui] = $m->{$relation}->map(function ($child) use ($fields) {
                if (isset($fields['@value'])) {
                    return $child->{$fields['@value']};
                }
                $translatable = property_exists($child, 'translatable') ? $child->translatable : [];
                $row = ['id' => $child->id];
                foreach ($fields as $uiKey => $col) {
                    $row[$uiKey] = $this->exportValue($child, $col, $translatable);
                }

                return $row;
            })->values()->all();
        }

        foreach ($this->def['computed'] ?? [] as $ui => $fn) {
            $out[$ui] = $fn($m);
        }

        // Extra UI attributes kept in `meta`
        foreach ((array) ($m->meta ?? []) as $k => $v) {
            $out[$k] ??= $v;
        }

        return $out;
    }

    private function exportValue(Model $m, string $col, array $translatable): mixed
    {
        if (in_array($col, $translatable, true)) {
            $t = $m->getTranslations($col);

            return $t ?: null;
        }
        $v = $m->getAttribute($col);
        if ($v instanceof Carbon) {
            return in_array($col, ['created_at', 'updated_at', 'last_login_at', 'read_at'], true) || str_ends_with($col, '_at') && ! in_array($col, ['expires_at'], true)
                ? $v->toIso8601String()
                : $v->format('Y-m-d');
        }
        if (is_string($v) && is_numeric($v) && preg_match('/^(amount|vat|total|paid|value|cost|contract_value|salary|housing|transport|qty|min_qty|gross|deductions|net|hours|overtime|retention_percent)$/', $col)) {
            return (float) $v;
        }

        return $v;
    }

    /* ------------------------------------------------------------ write */

    /** Apply a UI payload to the model (not saved). Returns nested payloads to sync after save. */
    public function fill(Model $m, array $data): array
    {
        $map = $this->def['map'] ?? [];
        $lookups = $this->def['lookups'] ?? [];
        $nestedDefs = $this->def['nested'] ?? [];
        $computed = array_keys($this->def['computed'] ?? []);
        $meta = (array) ($m->meta ?? []);
        $nested = [];

        foreach ($data as $ui => $value) {
            if (in_array($ui, ['_pk', 'createdAt', 'updatedAt'], true) || in_array($ui, $computed, true) && $ui !== 'read') {
                continue;
            }
            if ($ui === 'id') {
                if ($this->keyColumn() !== 'id' && $value !== null && $value !== '') {
                    $m->{$this->keyColumn()} = Str::slug((string) $value) ?: (string) $value;
                }

                continue;
            }
            if (isset($nestedDefs[$ui])) {
                $nested[$ui] = (array) $value;

                continue;
            }
            if (isset($lookups[$ui])) {
                [$col, $class, $match] = $lookups[$ui];
                $m->{$col} = $value ? $class::query()->where($match, $value)->value('id') : null;

                continue;
            }
            // notification read flag ↔ read_at
            if ($ui === 'read' && in_array('read_at', $this->columns, true)) {
                $m->read_at = $value ? ($m->read_at ?? now()) : null;

                continue;
            }

            $col = $map[$ui] ?? Str::snake($ui);
            if (! in_array($col, $this->columns, true) || $col === 'meta') {
                $meta[$ui] = $this->storeUploads($value);   // unknown UI field → meta

                continue;
            }
            if ($col === 'password') {
                if ($value) {
                    $m->password = $value;                   // hashed by the model cast
                }

                continue;
            }
            if (($this->def['nullAs'][$ui] ?? null) === $value) {
                $value = null;   // UI keyword meaning "none" (e.g. attendance site 'office')
            }
            if (str_ends_with($col, '_id') && $value !== null && $value !== '' && ! is_numeric($value)) {
                $value = null;   // safety net: a non-numeric value can never reach a foreign-key column
            }
            $m->{$col} = $this->normalize($m, $col, $this->storeUploads($value));
        }

        if (in_array('meta', $this->columns, true)) {
            $m->meta = $meta ?: null;
        }

        return $nested;
    }

    /** Replace child rows of a nested relation with the UI list. */
    public function syncNested(Model $m, array $nested): void
    {
        foreach ($nested as $ui => $rows) {
            [$relation, $fields, $orderCol] = $this->def['nested'][$ui] + [2 => null];
            $m->{$relation}()->delete();
            foreach (array_values($rows) as $i => $row) {
                $attrs = [];
                if (isset($fields['@value'])) {
                    $attrs[$fields['@value']] = $this->storeUploads($row);
                } else {
                    foreach ($fields as $uiKey => $col) {
                        if (array_key_exists($uiKey, (array) $row)) {
                            $attrs[$col] = $this->storeUploads($row[$uiKey]);
                        }
                    }
                }
                if ($orderCol) {
                    $attrs[$orderCol] = $i;
                }
                $child = $m->{$relation}()->make();
                foreach ($attrs as $col => $v) {
                    $child->{$col} = $this->normalizeChild($child, $col, $v);
                }
                $child->save();
            }
        }
    }

    private function normalize(Model $m, string $col, mixed $value): mixed
    {
        $translatable = property_exists($m, 'translatable') ? $m->translatable : [];
        if (in_array($col, $translatable, true)) {
            return is_array($value) ? $value : ($value === null || $value === '' ? null : ['ar' => (string) $value, 'en' => (string) $value]);
        }
        if ($value === '') {
            return null;
        }
        // an array sent to a plain column (not cast to json/array): {ar,en} → the active language, else JSON text
        if (is_array($value) && ! $m->hasCast($col, ['array', 'json', 'object', 'collection', 'encrypted:array'])) {
            return isset($value['ar']) || isset($value['en']) ? (string) ($value[app()->getLocale()] ?? $value['ar'] ?? $value['en']) : json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T/', $value)) {
            return Carbon::parse($value);
        }

        return $value;
    }

    private function normalizeChild(Model $child, string $col, mixed $value): mixed
    {
        $translatable = property_exists($child, 'translatable') ? $child->translatable : [];
        if (in_array($col, $translatable, true) && ! is_array($value)) {
            return ['ar' => (string) $value, 'en' => (string) $value];
        }
        if ($col === 'date' && is_string($value) && strlen($value) > 10) {
            return Carbon::parse($value)->toDateString();
        }
        if ($col === 'created_at' && is_string($value)) {
            return Carbon::parse($value);
        }

        return $value;
    }

    /** data:image/…;base64 strings (from the UI image fields) → stored files under uploads/. */
    private function storeUploads(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($v) => $this->storeUploads($v), $value);
        }
        if (! is_string($value) || ! preg_match('#^data:([\w.+-]+/[\w.+-]+);base64,#', $value, $mm)) {
            return $value;
        }
        $ext = self::UPLOAD_TYPES[strtolower($mm[1])] ?? null;
        if (! $ext) {
            return null;   // unsupported type → dropped (never stored)
        }
        $path = 'uploads/'.Str::kebab($this->resource).'/'.now()->format('Y/m').'/'.Str::uuid().'.'.$ext;
        Storage::disk('public')->put($path, base64_decode(substr($value, strpos($value, ',') + 1)));

        return 'storage/'.$path;   // public URL path (php artisan storage:link)
    }

    /* ------------------------------------------------------------ access */

    public function canRead($user): bool
    {
        $read = $this->def['read'] ?? null;
        if ($read === 'staff') {
            return (bool) $user;
        }

        return $user && ($user->canAccess($this->def['module']) || ($read && collect(Arr::wrap(config("upc.read_groups.$read", $read)))->contains(fn ($m) => $user->canAccess($m))));
    }

    public function canWrite($user): bool
    {
        return $user && empty($this->def['readonly']) && $user->canAccess($this->def['module']);
    }
}
