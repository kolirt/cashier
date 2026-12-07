<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\CrmUser\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class CrmUserSearchCriteria implements CriteriaInterface
{
    public function __construct(
        public string $term,
    ) {}
}
