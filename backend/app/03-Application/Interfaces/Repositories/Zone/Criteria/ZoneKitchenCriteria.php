<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Zone\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class ZoneKitchenCriteria implements CriteriaInterface
{
    public function __construct(
        public string $kitchenId,
    ) {}
}
