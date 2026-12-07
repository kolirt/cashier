<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Zone\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class ZoneIsActiveCriteria implements CriteriaInterface
{
    public function __construct(
        public bool $isActive,
    ) {}
}
