<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Services\Results;

/**
 * The delivery outcome for a located zone and a cart subtotal: the price to
 * charge (in cents), whether the free-delivery threshold applied, and whether
 * the subtotal is below the zone's minimum order amount.
 */
final readonly class DeliveryQuote
{
    public function __construct(
        public int $price,
        public bool $freeApplied,
        public bool $belowMin,
    ) {}
}
