<?php

namespace App\Models\Concerns;

/**
 * `meta` JSON column: extra UI attributes that are not first-class columns
 * (see App\Erp\ResourceMapper). Also applies tenant isolation — every
 * registry model is tenant-scoped (see BelongsToTenant).
 */
trait HasMeta
{
    use BelongsToTenant;

    public function initializeHasMeta(): void
    {
        $this->mergeCasts(['meta' => 'array']);
    }
}
