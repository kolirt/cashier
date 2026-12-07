<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Tag\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Filter tags down to those whose region belongs to the given shop
 * (tag → region → shop).
 */
final readonly class TagShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
