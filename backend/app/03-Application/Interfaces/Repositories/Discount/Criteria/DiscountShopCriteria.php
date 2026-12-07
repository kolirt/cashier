<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Discount\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter discounts down to those whose region belongs to the given shop
 * (discount → region → shop).
 */
final readonly class DiscountShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
