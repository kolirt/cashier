<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\BalanceType;

use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentBalanceTypeSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private BalanceTypeSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $term = '%'.$this->criteria->term.'%';

        return $query->where(function (Builder $query) use ($term) {
            $query->where('code', 'like', $term)
                ->orWhere('name', 'like', $term);
        });
    }
}
