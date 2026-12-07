<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Kitchen\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class KitchenRegionCriteria implements CriteriaInterface
{
    public function __construct(
        public string $regionId,
    ) {}
}
