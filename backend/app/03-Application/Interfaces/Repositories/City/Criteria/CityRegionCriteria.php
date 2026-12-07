<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\City\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class CityRegionCriteria implements CriteriaInterface
{
    public function __construct(
        public string $regionId,
    ) {}
}
