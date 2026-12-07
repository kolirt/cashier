<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Street;

use App\Application\Interfaces\Repositories\Street\Criteria\StreetSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentStreetSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private StreetSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        // Street names are stored as a JSON locale map; a substring match over
        // the raw JSON is sufficient for the back-office search box.
        return $query->where('name', 'like', '%'.$this->criteria->term.'%');
    }
}
