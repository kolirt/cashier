<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Promotion\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class PromotionRegionCriteria implements CriteriaInterface
{
    public function __construct(
        public string $regionId,
    ) {}
}
