<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Street\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter streets down to those whose city's region belongs to the given shop
 * (street → city → region → shop).
 */
final readonly class StreetShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
