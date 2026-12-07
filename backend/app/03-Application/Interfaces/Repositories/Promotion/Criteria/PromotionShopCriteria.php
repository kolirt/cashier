<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Promotion\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter promotions down to those whose region belongs to the given shop
 * (promotion → region → shop).
 */
final readonly class PromotionShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
