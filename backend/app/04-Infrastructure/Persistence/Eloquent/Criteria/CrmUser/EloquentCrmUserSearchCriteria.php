<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\CrmUser;

use App\Application\Interfaces\Repositories\CrmUser\Criteria\CrmUserSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentCrmUserSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private CrmUserSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $term = '%'.$this->criteria->term.'%';

        return $query->where(function (Builder $query) use ($term) {
            $query->where('name', 'like', $term)
                ->orWhere('email', 'like', $term);
        });
    }
}
