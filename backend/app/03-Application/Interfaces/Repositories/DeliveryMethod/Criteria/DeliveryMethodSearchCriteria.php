<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\DeliveryMethod\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class DeliveryMethodSearchCriteria implements CriteriaInterface
{
    public function __construct(
        public string $term,
    ) {}
}
