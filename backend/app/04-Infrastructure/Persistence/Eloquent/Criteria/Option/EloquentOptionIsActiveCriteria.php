<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Option;

use App\Application\Interfaces\Repositories\Option\Criteria\OptionIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentOptionIsActiveCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private OptionIsActiveCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('is_active', $this->criteria->isActive);
    }
}
