<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Shop\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class ShopSearchCriteria implements CriteriaInterface
{
    public function __construct(
        public string $term,
    ) {}
}
