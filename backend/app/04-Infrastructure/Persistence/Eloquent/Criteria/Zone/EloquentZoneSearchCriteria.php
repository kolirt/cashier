<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Zone;

use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentZoneSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ZoneSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('name', 'like', '%'.$this->criteria->term.'%');
    }
}
