<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\DeliveryMethod\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Restrict a delivery methods query to the scope a non-admin user is allowed to
 * see: any delivery method whose region is in `regionIds` OR whose region's shop
 * is in `shopIds`. This lets both shop-scoped and region-scoped grants drive the
 * visible set.
 */
final readonly class DeliveryMethodScopeCriteria implements CriteriaInterface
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
