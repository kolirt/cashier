<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Category;

use App\Application\Interfaces\Repositories\Category\Criteria\CategoryIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentCategoryIsActiveCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private CategoryIsActiveCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('is_active', $this->criteria->isActive);
    }
}
