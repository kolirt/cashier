<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Promocode;

use App\Application\Interfaces\Repositories\Promocode\Criteria\PromocodeSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentPromocodeSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private PromocodeSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('code', 'like', '%'.$this->criteria->term.'%');
    }
}
