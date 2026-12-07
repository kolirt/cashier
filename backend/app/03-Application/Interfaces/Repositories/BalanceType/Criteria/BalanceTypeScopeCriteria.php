<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\BalanceType\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Restrict a balance-types query to the scope a non-admin user may see: any
 * balance type whose region is in `regionIds` OR whose region's shop is in
 * `shopIds`.
 */
final readonly class BalanceTypeScopeCriteria implements CriteriaInterface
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
