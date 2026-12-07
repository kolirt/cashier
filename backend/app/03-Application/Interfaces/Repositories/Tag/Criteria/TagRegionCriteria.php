<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Tag\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class TagRegionCriteria implements CriteriaInterface
{
    public function __construct(
        public string $regionId,
    ) {}
}
