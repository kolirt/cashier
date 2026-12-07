<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Product\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter products down to those whose region belongs to the given shop
 * (product → region → shop).
 */
final readonly class ProductShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
