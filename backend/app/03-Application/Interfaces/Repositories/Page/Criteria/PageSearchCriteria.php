<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Page\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class PageSearchCriteria implements CriteriaInterface
{
    public function __construct(
        public string $term,
    ) {}
}
