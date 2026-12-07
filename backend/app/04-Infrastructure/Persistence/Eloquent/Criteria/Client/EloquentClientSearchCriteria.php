<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Client;

use App\Application\Interfaces\Repositories\Client\Criteria\ClientSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentClientSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ClientSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $term = '%'.$this->criteria->term.'%';

        return $query->where(function (Builder $query) use ($term) {
            $query->where('phone', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('name', 'like', $term);
        });
    }
}
