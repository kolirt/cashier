<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Promocode\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class PromocodeRegionCriteria implements CriteriaInterface
{
    public function __construct(
        public string $regionId,
    ) {}
}
