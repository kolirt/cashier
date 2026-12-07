<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Promotion\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class PromotionSearchCriteria implements CriteriaInterface
{
    public function __construct(
        public string $term,
    ) {}
}
