<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\ProductVariation\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter product variations down to those whose product's region belongs to
 * the given shop (variation → product → region → shop).
 */
final readonly class ProductVariationShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
