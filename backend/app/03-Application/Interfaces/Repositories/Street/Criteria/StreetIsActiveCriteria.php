<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Street\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class StreetIsActiveCriteria implements CriteriaInterface
{
    public function __construct(
        public bool $isActive,
    ) {}
}
