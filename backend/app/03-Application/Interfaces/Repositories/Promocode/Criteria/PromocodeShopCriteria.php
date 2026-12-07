<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Promocode\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter promocodes down to those whose region belongs to the given shop
 * (promocode → region → shop).
 */
final readonly class PromocodeShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
