<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Option\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class OptionIsActiveCriteria implements CriteriaInterface
{
    public function __construct(
        public bool $isActive,
    ) {}
}
