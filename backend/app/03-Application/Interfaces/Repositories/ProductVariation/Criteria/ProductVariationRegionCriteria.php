<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\ProductVariation\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter product variations down to those whose product belongs to the given
 * region (variation → product → region).
 */
final readonly class ProductVariationRegionCriteria implements CriteriaInterface
{
    public function __construct(
        public string $regionId,
    ) {}
}
