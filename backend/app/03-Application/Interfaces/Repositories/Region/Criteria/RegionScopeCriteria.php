<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Region\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Restrict a regions query to the scope a non-admin user is allowed to see: any
 * region whose shop is in `shopIds` OR whose own id is in `regionIds`. This lets
 * both shop-scoped and region-scoped grants drive the visible region set.
 */
final readonly class RegionScopeCriteria implements CriteriaInterface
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
