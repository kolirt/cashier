<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\BalanceType\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class BalanceTypeIsActiveCriteria implements CriteriaInterface
{
    public function __construct(
        public bool $isActive,
    ) {}
}
