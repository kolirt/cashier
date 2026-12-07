<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Discount\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class DiscountVariationCriteria implements CriteriaInterface
{
    public function __construct(
        public string $productVariationId,
    ) {}
}
