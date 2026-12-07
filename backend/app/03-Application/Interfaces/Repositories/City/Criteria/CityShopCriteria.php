<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\City\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter cities down to those whose region belongs to the given shop
 * (city → region → shop).
 */
final readonly class CityShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
