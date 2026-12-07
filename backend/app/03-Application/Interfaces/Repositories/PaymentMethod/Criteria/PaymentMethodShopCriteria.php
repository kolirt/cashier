<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\PaymentMethod\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter payment methods down to those whose region belongs to the given shop
 * (payment method → region → shop).
 */
final readonly class PaymentMethodShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
