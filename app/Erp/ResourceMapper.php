<?php

namespace App\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

    /** Columns never writable through the generic API (server-owned / sensitive). */
    private const DENY = ['tenant_id','meta','remember_token','email_verified_at','last_login_at','is_platform_admin',
        'created_at','updated_at','deleted_at','two_factor_secret','two_factor_recovery_codes','two_factor_confirmed_at',
        'session_version','password_changed_at'];
    private const META_KEYS = ['poRef','paidAt','receivedAt','lastService','action','warehouse','name','by','system','mep','lines',
        'demo','notes','note','color','icon','tags','attachments','images','gallery','cover','file','files','document','documents',
        'source','channel','campaign','priority','stage','probability','discount','tax','total','subtotal','balance','paid',
        'start','end','date','time','location','address','phone','email','website','social','seo','hero','stats','extra','custom'];
    private const META_DENY = ['password','token','secret','role','roles','modules','tenant','tenantId','isPlatformAdmin','portal','portalAccess','apiKey','privateKey'];
    private const PUBLIC_RESOURCES = ['projects','categories','services','partners','certificates','records','equipment','media'];
    private const FK_TABLES = ['manager_id'=>'users','engineer_id'=>'users','owner_id'=>'users','assignee_id'=>'users','inspector_id'=>'users',
        'uploaded_by'=>'users','recorded_by'=>'users','approved_by'=>'users','waived_by'=>'users','user_id'=>'users','client_id'=>'clients',
        'project_id'=>'projects','portfolio_project_id'=>'portfolio_projects','category_id'=>'categories','role_id'=>'roles',
        'crm_company_id'=>'crm_companies','crm_lead_id'=>'crm_leads','crm_contact_id'=>'crm_contacts','deal_id'=>'deals',
        'supplier_id'=>'suppliers','warehouse_id'=>'warehouses','inventory_item_id'=>'inventory_items','purchase_order_id'=>'purchase_orders',
        'purchase_order_item_id'=>'purchase_order_items','quotation_id'=>'quotations','invoice_id'=>'invoices','contract_id'=>'contracts',
        'subcontractor_id'=>'subcontractors','subcontract_agreement_id'=>'subcontract_agreements','development_id'=>'developments',
        'unit_id'=>'units','broker_id'=>'brokers','lead_id'=>'crm_leads','sale_contract_id'=>'sale_contracts',
        'installment_schedule_id'=>'installment_schedules','lease_id'=>'leases','employee_id'=>'employees','expense_id'=>'expenses',
        'supervisor_id'=>'employees','leader_employee_id'=>'employees','crew_id'=>'crews','shift_id'=>'shifts','equipment_id'=>'equipment'];
    private array $columns;
    private array $columnInfo = [];
    private array $lookupCache = [];
    private int $uploadCount = 0;
    private static array $schemaCache = [];

    public function __construct(private readonly string $resource, private readonly array $def)
    {
        $model = new $def['model'];
        $table = $model->getTable();
        self::$schemaCache[$table] ??= collect(Schema::getColumns($table))->keyBy('name')->all();
        $this->columnInfo = self::$schemaCache[$table];
        $this->columns = array_keys($this->columnInfo);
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
        $hidden = array_merge($this->def['hidden'] ?? [], ['meta', 'remember_token', 'tenant_id', 'is_platform_admin', 'password', 'two_factor_secret', 'two_factor_recovery_codes', 'session_version']);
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
            $out[$ui] = $m->{$col} ? ($this->lookupCache[$ui][$m->{$col}] ?? $class::query()->whereKey($m->{$col})->value($match)) : null;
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
            if (! in_array($k, self::META_DENY, true)) {
                $out[$k] ??= $v;
            }
        }

        return $out;
    }

    /** Preload lookup values for a collection (avoids one query per row). */
    public function prepare(iterable $models): static
    {
        foreach ($this->def['lookups'] ?? [] as $ui => [$col, $class, $match]) {
            $ids = collect($models)->pluck($col)->filter()->unique()->values();
            $this->lookupCache[$ui] = $ids->isEmpty() ? [] : $class::query()->whereIn('id', $ids)->pluck($match, 'id')->all();
        }
        return $this;
    }

    private function exportValue(Model $m, string $col, array $translatable): mixed
    {
        if (in_array($col, $translatable, true)) {
            $t = $m->getTranslations($col);

            return $t ?: null;
        }
        $v = $m->getAttribute($col);
        if (is_string($v) && str_starts_with($v, 'private:')) {
            return 'erp/files/'.substr($v, strlen('private:'));
        }
        if ($v instanceof Carbon) {
            return in_array($col, ['created_at', 'updated_at', 'last_login_at', 'read_at'], true) || str_ends_with($col, '_at') && ! in_array($col, ['expires_at'], true)
                ? $v->toIso8601String()
                : $v->format('Y-m-d');
        }
        if (is_string($v) && is_numeric($v) && preg_match('/^(amount|vat|total|paid|value|cost|contract_value|salary|housing|transport|qty|min_qty|gross|deductions|net|hours|overtime|retention_percent|subtotal|discount|tax|unit_price|tax_rate|tax_amount|line_total|received_qty|rate|gross_amount|retention_amount|advance_recovery|net_amount)$/', $col)) {
            return (float) $v;
        }

        return $v;
    }

    /* ------------------------------------------------------------ write */

    /** Apply a UI payload to the model (not saved). Returns nested payloads to sync after save.
     *  Hardened (Sprint 7): derived field whitelist, type/FK validation, sensitive
     *  columns blocked, meta keys allowlisted + bounded, uploads verified. */
    public function fill(Model $m, array $data, $actor = null): array
    {
        $map = $this->def['map'] ?? [];
        $lookups = $this->def['lookups'] ?? [];
        $nestedDefs = $this->def['nested'] ?? [];
        $computed = array_keys($this->def['computed'] ?? []);
        $meta = (array) ($m->meta ?? []);
        $nested = [];
        $this->uploadCount = 0;
        $errors = [];

        foreach ($data as $ui => $value) {
            if (! is_string($ui) || ! preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $ui)) {
                $errors[$ui] = ['Invalid field name'];
                continue;
            }
            if (in_array($ui, ['_pk', 'createdAt', 'updatedAt'], true) || (in_array($ui, $computed, true) && $ui !== 'read')) {
                continue;
            }
            if ($ui === 'id') {
                if ($this->keyColumn() !== 'id' && $value !== null && $value !== '') {
                    $slug = Str::slug((string) $value) ?: (string) $value;
                    if ($m->exists && $slug !== (string) $m->{$this->keyColumn()}) {
                        $errors['id'] = ['The slug cannot be changed after creation'];
                    } elseif (! preg_match('/^[a-z0-9][a-z0-9\-]{0,99}$/', $slug)) {
                        $errors['id'] = ['Invalid slug'];
                    } else {
                        $m->{$this->keyColumn()} = $slug;
                    }
                }
                continue;
            }
            if (isset($nestedDefs[$ui])) {
                if (! is_array($value) || count($value) > 500) {
                    $errors[$ui] = ['Must be a list of at most 500 rows'];
                    continue;
                }
                $nested[$ui] = $value;
                continue;
            }
            if (isset($lookups[$ui])) {
                [$col, $class, $match] = $lookups[$ui];
                if ($value === null || $value === '') {
                    $m->{$col} = null;
                    continue;
                }
                if (! is_scalar($value)) {
                    $errors[$ui] = ['Invalid value'];
                    continue;
                }
                $target = $class::query()->where($match, $value)->first();
                if (! $target) {
                    $errors[$ui] = ['The linked record does not exist'];
                    continue;
                }
                // Assigning a full-access role requires a platform admin / full-access actor.
                if ($this->resource === 'users' && $ui === 'role' && $target->allows('*')
                    && ! ($actor && method_exists($actor, 'isPlatformAdmin') && ($actor->isPlatformAdmin() || $actor->role?->allows('*')))) {
                    $errors[$ui] = ['Only a platform admin can assign a full-access role'];
                    continue;
                }
                $m->{$col} = $target->getKey();
                continue;
            }
            if ($ui === 'read' && in_array('read_at', $this->columns, true)) {
                $m->read_at = $value ? ($m->read_at ?? now()) : null;
                continue;
            }

            $col = $map[$ui] ?? Str::snake($ui);
            $isSnakeAlias = ! isset($map[$ui]) && $ui === $col && Str::camel($col) !== $ui;

            // Sensitive / server-owned columns: round-tripped identical values are
            // ignored; any attempt to change them through the generic API is rejected.
            if (in_array($col, self::DENY, true) || $col === 'password' || $col === 'role_id') {
                $current = $m->exists ? $m->getAttribute($col) : null;
                $same = $value === null || $value === '' || (string) $value === (string) $current
                    || ($col === 'password' && $value === '********');
                if (! $same) {
                    $errors[$ui] = ['This field cannot be changed through this API'];
                }
                continue;
            }
            if ($isSnakeAlias && in_array($col, $this->columns, true)) {
                $errors[$ui] = ['Use the camelCase field name'];
                continue;
            }

            if (! in_array($col, $this->columns, true)) {
                // Unknown UI field → meta, but only allowlisted/bounded keys.
                if (in_array($ui, self::META_DENY, true)) {
                    $errors[$ui] = ['This field is not allowed'];
                    continue;
                }
                $allow = array_merge(self::META_KEYS, $this->def['meta'] ?? [], array_keys($meta));
                if (! in_array($ui, $allow, true)) {
                    $errors[$ui] = ['Unknown field'];
                    continue;
                }
                if ($value === null) {
                    unset($meta[$ui]);
                    continue;
                }
                if (! $this->bounded($value, 0)) {
                    $errors[$ui] = ['Value is too large or too deeply nested'];
                    continue;
                }
                try {
                    $meta[$ui] = $this->storeUploads($value, $ui);
                } catch (ValidationException $e) {
                    $errors += $e->errors();
                }
                continue;
            }

            // roles.modules: validate subset; '*' only for platform/full-access actors
            if ($this->resource === 'roles' && $col === 'modules') {
                $mods = is_array($value) ? array_values(array_filter($value, 'is_string')) : null;
                if ($mods === null || count($mods) !== count((array) $value)) {
                    $errors[$ui] = ['Modules must be a list of module keys'];
                    continue;
                }
                $known = array_merge(Registry::modules(), ['*'], config('upc.nav_keys', []),
                    collect(config('upc.erp_nav', []))->flatMap(fn ($g) => collect($g['items'] ?? $g)->pluck('module')->filter())->all());
                $unknown = array_diff($mods, $known);
                // nav structure varies; only hard-reject clearly bogus keys
                $bogus = array_filter($unknown, fn ($k) => ! preg_match('/^[a-z][a-z0-9\-]{0,63}$/', $k));
                if ($bogus) {
                    $errors[$ui] = ['Unknown module keys: '.implode(', ', $bogus)];
                    continue;
                }
                if (in_array('*', $mods, true) && ! ($actor && method_exists($actor, 'isPlatformAdmin')
                    && ($actor->isPlatformAdmin() || $actor->role?->allows('*')))) {
                    $errors[$ui] = ['Only a platform admin can grant full access'];
                    continue;
                }
                $m->modules = $mods;
                continue;
            }

            if (($this->def['nullAs'][$ui] ?? null) === $value) {
                $value = null;
            }
            try {
                $value = $this->storeUploads($value, $ui);
            } catch (ValidationException $e) {
                $errors += $e->errors();
                continue;
            }
            if (is_string($value) && preg_match('#^(?:.*/)?erp/files/(uploads/.+)$#', $value, $fm)) {
                $value = 'private:'.$fm[1];
            }
            if ($col === 'currency' && is_string($value)) {
                $value = strtoupper(trim($value));
            }
            $value = $this->normalize($m, $col, $value);
            $translatable = property_exists($m, 'translatable') ? $m->translatable : [];
            $err = in_array($col, $translatable, true) ? null : $this->validateColumn($m, $col, $value);
            if ($err) {
                $errors[$ui] = [$err];
                continue;
            }
            $m->{$col} = $value;
        }

        if (count($meta) > 60 || strlen((string) json_encode($meta)) > 65536) {
            $errors['meta'] = ['Meta data is too large'];
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        if (in_array('meta', $this->columns, true)) {
            $m->meta = $meta ?: null;
        }

        return $nested;
    }

    /** Type / FK / enum validation for one column value. Returns error or null. */
    private function validateColumn(Model $m, string $col, mixed $value): ?string
    {
        $info = $this->columnInfo[$col] ?? [];
        $type = strtolower($info['type_name'] ?? $info['type'] ?? 'varchar');
        if ($value === null || $value === '') {
            return null; // required-ness enforced after Autofill in the controller
        }
        if (str_ends_with($col, '_id')) {
            if (! is_numeric($value) || (int) $value != $value || (int) $value <= 0) {
                return 'Must be a valid linked record id';
            }
            $table = self::FK_TABLES[$col] ?? Str::plural(Str::beforeLast($col, '_id'));
            if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                $q = \Illuminate\Support\Facades\DB::table($table)->where('id', (int) $value);
                if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'tenant_id')) {
                    $tenantId = $m->tenant_id ?? app(\App\Saas\TenantContext::class)->id();
                    if ($tenantId !== null) {
                        $q->where(fn ($w) => $w->where('tenant_id', $tenantId)->orWhereNull('tenant_id'));
                    }
                }
                if (! $q->exists()) {
                    return 'The linked record does not exist';
                }
            }
            return null;
        }
        if ($col === 'status' && is_string($value) && ! preg_match('/^[a-z][a-z0-9_\-]{0,31}$/', $value)) {
            return 'Invalid status';
        }
        if ($col === 'email' && is_string($value) && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return 'Invalid email address';
        }
        if ($col === 'currency' && is_string($value) && ! preg_match('/^[A-Z]{3}$/', $value)) {
            return 'Currency must be a 3-letter ISO code';
        }
        return match (true) {
            in_array($type, ['integer', 'bigint', 'smallint', 'tinyint', 'mediumint'], true) && ! $m->hasCast($col, ['boolean'])
                => is_numeric($value) && (int) $value == $value ? null : 'Must be a whole number',
            in_array($type, ['decimal', 'numeric', 'double', 'float', 'real'], true)
                => is_numeric($value) ? null : 'Must be a number',
            $type === 'boolean' || $m->hasCast($col, ['boolean'])
                => in_array($value, [true, false, 0, 1, '0', '1'], true) ? null : 'Must be true or false',
            in_array($type, ['date'], true)
                => is_string($value) && strtotime($value) !== false ? null : 'Invalid date',
            in_array($type, ['datetime', 'timestamp'], true)
                => is_string($value) && strtotime($value) !== false ? null : 'Invalid date/time',
            in_array($type, ['json', 'jsonb'], true)
                => is_array($value) && $this->bounded($value, 0) ? null : 'Must be a bounded object/list',
            in_array($type, ['varchar', 'char'], true)
                => is_scalar($value) && mb_strlen((string) $value) <= 255 ? null : 'Text is too long (max 255)',
            in_array($type, ['text', 'mediumtext', 'longtext'], true)
                => is_scalar($value) && mb_strlen((string) $value) <= 20000 ? null : 'Text is too long',
            default => is_scalar($value) || is_array($value) ? null : 'Invalid value',
        };
    }

    private function bounded(mixed $value, int $depth): bool
    {
        if ($depth > 4) {
            return false;
        }
        if (is_string($value)) {
            return strlen($value) <= 20000 || str_starts_with($value, 'data:');
        }
        if (is_array($value)) {
            if (count($value) > 500) {
                return false;
            }
            foreach ($value as $v) {
                if (! $this->bounded($v, $depth + 1)) {
                    return false;
                }
            }
        }
        return is_scalar($value) || is_array($value) || $value === null;
    }

    /** Replace child rows of a nested relation with the UI list (whitelisted fields only). */
    public function syncNested(Model $m, array $nested, $actor = null): void
    {
        foreach ($nested as $ui => $rows) {
            [$relation, $fields, $orderCol] = $this->def['nested'][$ui] + [2 => null];
            $m->{$relation}()->delete();
            foreach (array_values($rows) as $i => $row) {
                $attrs = [];
                if (isset($fields['@value'])) {
                    $attrs[$fields['@value']] = $this->storeUploads($row, $ui);
                } else {
                    foreach ($fields as $uiKey => $col) {
                        if (array_key_exists($uiKey, (array) $row)) {
                            $v = $row[$uiKey];
                            if ($col === 'author_type') {
                                $v = $actor instanceof \App\Models\Client ? 'client' : 'staff';
                            }
                            if (is_string($v) && mb_strlen($v) > 20000) {
                                throw ValidationException::withMessages([$ui => ['Nested value is too long']]);
                            }
                            $attrs[$col] = $this->storeUploads($v, $uiKey);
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
            if (is_array($value)) {
                return collect($value)->only(['ar', 'en'])->map(fn ($v) => is_scalar($v) ? (string) $v : '')->all();
            }
            return $value === null || $value === '' ? null : ['ar' => (string) $value, 'en' => (string) $value];
        }
        if ($value === '') {
            return null;
        }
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

    /**
     * data:<mime>;base64 uploads → verified files. CMS/public resources go to the
     * public disk; everything else to the private disk behind an authenticated
     * download route. Declared MIME must match sniffed content; size/count capped.
     */
    private function storeUploads(mixed $value, string $field = ''): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($v) => $this->storeUploads($v, $field), $value);
        }
        if (! is_string($value) || ! preg_match('#^data:([\w.+-]+/[\w.+-]+);base64,#', $value, $mm)) {
            return $value;
        }
        if (! preg_match('/(file|image|photo|cover|logo|avatar|src|path|gallery|attachment|document|icon)/i', $field)) {
            throw ValidationException::withMessages([$field => ['Uploads are only allowed in file fields']]);
        }
        if (++$this->uploadCount > 20) {
            throw ValidationException::withMessages([$field => ['Too many files in one request (max 20)']]);
        }
        $declared = strtolower($mm[1]);
        $ext = self::UPLOAD_TYPES[$declared] ?? null;
        $binary = base64_decode(substr($value, strpos($value, ',') + 1), true);
        $max = (int) config('upc.upload_max_bytes', 10 * 1024 * 1024);
        if (! $ext || $binary === false || $binary === '') {
            throw ValidationException::withMessages([$field => ['Unsupported or corrupt file type']]);
        }
        if (strlen($binary) > $max) {
            throw ValidationException::withMessages([$field => ['File is too large (max '.round($max / 1048576).' MB)']]);
        }
        $sniffed = (new \finfo(FILEINFO_MIME_TYPE))->buffer($binary) ?: '';
        $family = fn (string $mime) => match (true) {
            str_starts_with($mime, 'image/') => 'image',
            $mime === 'application/pdf' => 'pdf',
            str_contains($mime, 'word') || str_contains($mime, 'officedocument.wordprocessing') => 'doc',
            str_contains($mime, 'excel') || str_contains($mime, 'spreadsheet') => 'xls',
            str_contains($mime, 'dwg') || str_contains($mime, 'acad') => 'dwg',
            default => $mime,
        };
        // Office Open XML sniffs as zip; DWG often sniffs as octet-stream.
        $ok = $family($sniffed) === $family($declared)
            || (in_array($ext, ['docx', 'xlsx'], true) && $sniffed === 'application/zip')
            || ($ext === 'dwg' && in_array($sniffed, ['application/octet-stream', 'image/vnd.dwg', 'application/acad'], true));
        if (! $ok) {
            throw ValidationException::withMessages([$field => ['File content does not match its declared type']]);
        }
        $tenantId = app(\App\Saas\TenantContext::class)->id() ?? 'shared';
        if (in_array($this->resource, self::PUBLIC_RESOURCES, true)) {
            $path = 'uploads/'.Str::kebab($this->resource).'/'.now()->format('Y/m').'/'.Str::uuid().'.'.$ext;
            Storage::disk('public')->put($path, $binary);
            return 'storage/'.$path;
        }
        $path = 'uploads/tenant-'.$tenantId.'/'.Str::kebab($this->resource).'/'.now()->format('Y/m').'/'.Str::uuid().'.'.$ext;
        Storage::disk('local')->put($path, $binary);
        return 'private:'.$path;
    }


    /* ------------------------------------------------------------ access */

    public function canRead($user): bool
    {
        $read = $this->def['read'] ?? null;
        if ($read === 'staff') {
            return $user && $user->status === 'active';
        }

        return $user && ($user->canAccess($this->def['module']) || ($read && collect(Arr::wrap(config("upc.read_groups.$read", $read)))->contains(fn ($m) => $user->canAccess($m))));
    }

    public function canWrite($user): bool
    {
        return $user && empty($this->def['readonly']) && $user->canAccess($this->def['module']);
    }
}
