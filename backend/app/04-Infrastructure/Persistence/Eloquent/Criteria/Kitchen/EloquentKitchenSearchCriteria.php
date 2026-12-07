<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Kitchen;

use App\Application\Interfaces\Repositories\Kitchen\Criteria\KitchenSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentKitchenSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private KitchenSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('name', 'like', '%'.$this->criteria->term.'%');
    }
}
