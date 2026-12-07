<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\ProductVariation\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class ProductVariationProductCriteria implements CriteriaInterface
{
    public function __construct(
        public string $productId,
    ) {}
}
