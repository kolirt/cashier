<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Region;

use App\Application\Interfaces\Repositories\Region\Criteria\RegionSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentRegionSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private RegionSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        // Region names are stored as a JSON locale map; a substring match over
        // the raw JSON is sufficient for the back-office search box.
        return $query->where('name', 'like', '%'.$this->criteria->term.'%');
    }
}
