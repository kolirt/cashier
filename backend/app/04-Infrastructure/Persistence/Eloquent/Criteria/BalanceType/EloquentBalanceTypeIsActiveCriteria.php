<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\BalanceType;

use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentBalanceTypeIsActiveCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private BalanceTypeIsActiveCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('is_active', $this->criteria->isActive);
    }
}
