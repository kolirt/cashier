<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Ingredient\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class IngredientRegionCriteria implements CriteriaInterface
{
    public function __construct(
        public string $regionId,
    ) {}
}
