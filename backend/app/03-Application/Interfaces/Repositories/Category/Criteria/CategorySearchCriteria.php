<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Category\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class CategorySearchCriteria implements CriteriaInterface
{
    public function __construct(
        public string $term,
    ) {}
}
