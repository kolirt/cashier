<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\ProductVariation\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class ProductVariationIsActiveCriteria implements CriteriaInterface
{
    public function __construct(
        public bool $isActive,
    ) {}
}
