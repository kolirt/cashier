<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Zone\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

/**
 * Restrict a zones query to the scope a non-admin user is allowed to see: any
 * zone whose kitchen belongs to a region in `regionIds` OR to a region whose
 * shop is in `shopIds`. This lets both shop-scoped and region-scoped grants
 * drive the visible set through the kitchen → region chain.
 */
final readonly class ZoneScopeCriteria implements CriteriaInterface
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
