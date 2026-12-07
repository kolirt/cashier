<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Ingredient\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter ingredients down to those whose region belongs to the given shop
 * (ingredient → region → shop).
 */
final readonly class IngredientShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
