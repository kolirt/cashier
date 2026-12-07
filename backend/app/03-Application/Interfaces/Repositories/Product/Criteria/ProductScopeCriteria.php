<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Product\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Restrict a products query to the scope a non-admin user is allowed to see:
 * any product whose region is in `regionIds` OR whose region's shop is in
 * `shopIds`. Both shop-scoped and region-scoped grants drive the visible set.
 */
final readonly class ProductScopeCriteria implements CriteriaInterface
{
    /**
     * @param  list<string>  $shopIds  Shop ULID strings.
     * @param  list<string>  $regionIds  Region ULID strings.
     */
    public function __construct(
        public array $shopIds,
        public array $regionIds,
    ) {}
}
