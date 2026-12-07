<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\ProductVariation;

use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentProductVariationIsActiveCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ProductVariationIsActiveCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('is_active', $this->criteria->isActive);
    }
}
