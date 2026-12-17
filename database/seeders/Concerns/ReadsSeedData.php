<?php

namespace Database\Seeders\Concerns;

use App\Models\User;

/** Loads database/data/{name}.json — the seed snapshot exported from the original front-end. */
trait ReadsSeedData
{
    protected function data(string $name): array
    {
        static $cache = [];

        return $cache[$name] ??= json_decode(file_get_contents(database_path("data/{$name}.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    /*
     * Seed ids ("j-bunat", "u2"…) → database ids, shared by ALL seeders.
     * (Kept in SeedIds, not in a trait static: each class using a trait gets its own copy of a static.)
     */
    protected function remember(string $group, string|int|null $key, int $id): void
    {
        if ($key !== null && $key !== '') {
            SeedIds::$ids[$group][(string) $key] = $id;
        }
    }

    protected function idOf(string $group, string|int|null $key): ?int
    {
        if ($key === null || $key === '') {
            return null;
        }
        if (! isset(SeedIds::$ids[$group][(string) $key]) && $group === 'user') {
            // seeders run separately (db:seed --class=…): resolve demo staff by email
            $email = collect($this->data('erp')['users'])->firstWhere('id', $key)['email'] ?? null;
            SeedIds::$ids[$group][(string) $key] = $email ? User::where('email', $email)->value('id') : null;
        }

        return SeedIds::$ids[$group][(string) $key] ?? null;
    }

    /** Ensure a {ar,en} array (plain strings become the same text in both languages). */
    protected function bi(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_array($value) ? $value : ['ar' => (string) $value, 'en' => (string) $value];
    }
}
