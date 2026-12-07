<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Category\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter categories down to those whose region belongs to the given shop
 * (category → region → shop).
 */
final readonly class CategoryShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
