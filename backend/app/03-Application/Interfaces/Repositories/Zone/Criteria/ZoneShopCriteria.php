<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Zone\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter zones down to those whose kitchen's region belongs to the given shop
 * (zone → kitchen → region → shop).
 */
final readonly class ZoneShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
