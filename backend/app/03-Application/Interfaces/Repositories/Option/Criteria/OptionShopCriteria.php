<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Option\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter options down to those whose region belongs to the given shop
 * (option → region → shop).
 */
final readonly class OptionShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
