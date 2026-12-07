<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\City\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class CitySearchCriteria implements CriteriaInterface
{
    public function __construct(
        public string $term,
    ) {}
}
