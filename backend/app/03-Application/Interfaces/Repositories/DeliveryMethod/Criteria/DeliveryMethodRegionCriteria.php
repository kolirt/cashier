<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\DeliveryMethod\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class DeliveryMethodRegionCriteria implements CriteriaInterface
{
    public function __construct(
        public string $regionId,
    ) {}
}
