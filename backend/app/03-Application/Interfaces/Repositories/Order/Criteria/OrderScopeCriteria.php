<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Order\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Restrict an orders query to a non-admin user's visible scope: any order whose
 * shop is in `shopIds` OR whose region is in `regionIds`. Orders carry both
 * columns, so shop-scoped and region-scoped grants both drive the visible set.
 */
final readonly class OrderScopeCriteria implements CriteriaInterface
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
