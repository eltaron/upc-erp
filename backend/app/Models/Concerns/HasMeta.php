<?php

namespace App\Models\Concerns;

/** `meta` JSON column: extra UI attributes that are not first-class columns (see App\Erp\ResourceMapper). */
trait HasMeta
{
    public function initializeHasMeta(): void
    {
        $this->mergeCasts(['meta' => 'array']);
    }
}
