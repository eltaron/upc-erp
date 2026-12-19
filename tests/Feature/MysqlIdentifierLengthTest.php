<?php

namespace Tests\Feature;

use App\Saas\TenantTables;
use Tests\TestCase;

/**
 * MySQL caps identifiers at 64 chars (error 1059); SQLite does not, so a
 * too-long auto-generated index/unique/foreign name only fails on MySQL.
 * Regression: installment_late_fees composite unique generated a 73-char
 * name. This test recomputes Laravel's default naming
 * ({table}_{columns}_{type}) for every schema definition in the migrations
 * and asserts nothing exceeds 64 chars.
 */
class MysqlIdentifierLengthTest extends TestCase
{
    private const MAX = 64;

    private function generated(string $table, array $columns, string $type): string
    {
        return str_replace(['-', ' '], '_', strtolower($table.'_'.implode('_', $columns).'_'.$type));
    }

    /** @return array<int, array{0:string,1:string}> [identifier, source] */
    private function identifiers(): array
    {
        $found = [];
        foreach (glob(database_path('migrations/*.php')) as $path) {
            $src = file_get_contents($path);
            $file = basename($path);
            // Split into chunks per Schema::create/table('name', ...)
            $parts = preg_split("/Schema::(?:create|table)\\(\\s*'([^']+)'/", $src, -1, PREG_SPLIT_DELIM_CAPTURE);
            for ($i = 1; $i < count($parts); $i += 2) {
                $table = $parts[$i];
                $chunk = $parts[$i + 1] ?? '';

                // Table-level ->index/unique/foreign/primary([...], 'name'?)
                if (preg_match_all("/->(index|unique|foreign|primary)\\(([^;]*?)\\)/", $chunk, $m, PREG_SET_ORDER)) {
                    foreach ($m as [, $type, $args]) {
                        preg_match_all("/'([^']+)'/", $args, $q);
                        $cols = $q[1];
                        if (! $cols) {
                            continue;
                        }
                        $explicit = null;
                        if (preg_match("/\\]\\s*,\\s*'([^']+)'/", $args, $e)) {
                            $explicit = $e[1];
                            $cols = array_values(array_diff($cols, [$explicit]));
                        } elseif ($type === 'foreign' && count($cols) > 1) {
                            $explicit = $cols[1];
                            $cols = [$cols[0]];
                        }
                        $found[] = [$explicit ?? $this->generated($table, $cols, $type), "$file $table $type"];
                    }
                }

                // Column-level definitions within a statement
                foreach (explode(';', $chunk) as $stmt) {
                    if (! preg_match("/\\\$table->(\\w+)\\(\\s*'([^']+)'/", $stmt, $cm)) {
                        continue;
                    }
                    [, $method, $col] = $cm;
                    if (in_array($method, ['index', 'unique', 'foreign'], true)) {
                        continue; // handled above
                    }
                    foreach (['unique', 'index'] as $type) {
                        if (preg_match("/->{$type}\\(\\s*(?:'([^']+)')?\\s*\\)/", $stmt, $mm)) {
                            $found[] = [($mm[1] ?? '') !== '' ? $mm[1] : $this->generated($table, [$col], $type), "$file $table column $type"];
                        }
                    }
                    if ($method === 'foreignId' && str_contains($stmt, '->constrained(')) {
                        $found[] = [$this->generated($table, [$col], 'foreign'), "$file $table foreignId"];
                    }
                }
            }

            // Dynamic loop definitions with literal table/column lists
            if (preg_match_all("/\\['([a-z_]+)',\\s*'([a-z_]+)'\\]/", $src, $pairs, PREG_SET_ORDER)
                && str_contains($src, 'compositeUniques')) {
                foreach ($pairs as [, $t, $c]) {
                    $found[] = [$this->generated($t, ['tenant_id', $c], 'unique'), "$file compositeUnique"];
                }
            }
            if (preg_match("/numberUniques = \\[([^\\]]+)\\]/", $src, $nu)) {
                preg_match_all("/'([^']+)'/", $nu[1], $tables);
                foreach ($tables[1] as $t) {
                    $found[] = [$this->generated($t, ['tenant_id', 'number'], 'unique'), "$file numberUnique"];
                }
            }
        }

        // tenant_id index added in a loop over every tenant table
        foreach (TenantTables::all() as $t) {
            $found[] = [$this->generated($t, ['tenant_id'], 'index'), 'TenantTables loop'];
        }

        return $found;
    }

    public function test_no_migration_identifier_exceeds_mysql_64_char_limit(): void
    {
        $identifiers = $this->identifiers();
        $this->assertNotEmpty($identifiers);
        $tooLong = array_filter($identifiers, fn ($r) => strlen($r[0]) > self::MAX);
        $this->assertSame([], array_values($tooLong),
            'Identifiers over 64 chars break MySQL migrations: '.json_encode($tooLong));
    }

    public function test_installment_late_fees_unique_has_short_explicit_name(): void
    {
        $src = file_get_contents(database_path('migrations/2026_10_11_000100_crm_hr_ledgers_polish.php'));
        $this->assertStringContainsString("'inst_late_fees_tenant_sched_period_unique'", $src);
        $this->assertLessThanOrEqual(self::MAX, strlen('inst_late_fees_tenant_sched_period_unique'));
    }
}
