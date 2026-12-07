<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Product\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class ProductCategoryCriteria implements CriteriaInterface
{
    public function __construct(
        public string $categoryId,
    ) {}
}
