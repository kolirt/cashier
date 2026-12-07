<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Region\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class RegionIsActiveCriteria implements CriteriaInterface
{
    public function __construct(
        public bool $isActive,
    ) {}
}
