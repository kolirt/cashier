<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\BalanceType\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class BalanceTypeRegionCriteria implements CriteriaInterface
{
    public function __construct(
        public string $regionId,
    ) {}
}
