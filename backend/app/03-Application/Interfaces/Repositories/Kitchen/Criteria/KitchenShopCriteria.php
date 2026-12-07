<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Kitchen\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter kitchens down to those whose region belongs to the given shop
 * (kitchen → region → shop).
 */
final readonly class KitchenShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
