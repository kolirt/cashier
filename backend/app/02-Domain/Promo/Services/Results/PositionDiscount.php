<?php

declare(strict_types=1);

namespace App\Domain\Promo\Services\Results;

use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Promo\Enums\DiscountSource;

/**
 * A traced slice of the discount attributed to one cart position: how many
 * units were discounted, by how much in total, and by which source.
 */
final readonly class PositionDiscount
{
    public function __construct(
        public ProductVariationId $variationId,
        public int $units,
        public int $amount,
        public DiscountSource $source,
        public ?string $sourceId,
    ) {}
}
