<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\ProductVariation\Traits;

trait ProductVariationGuards
{
    /**
     * A product variation has no structural invariants of its own — price,
     * weight, quantity, and sort order are all validated by their value
     * objects on construction, so there is nothing left to guard here.
     */
    public function guard(): void
    {
        // Intentionally empty — all invariants are enforced by the value objects.
    }
}
