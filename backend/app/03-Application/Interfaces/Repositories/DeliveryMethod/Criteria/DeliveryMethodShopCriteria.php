<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\DeliveryMethod\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter delivery methods down to those whose region belongs to the given shop
 * (delivery method → region → shop).
 */
final readonly class DeliveryMethodShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
