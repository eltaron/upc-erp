<?php

namespace Database\Seeders\Concerns;

/** Process-wide map of seed ids → database ids, shared by every seeder in one run. */
final class SeedIds
{
    /** @var array<string, array<string, int|null>> */
    public static array $ids = [];
}
