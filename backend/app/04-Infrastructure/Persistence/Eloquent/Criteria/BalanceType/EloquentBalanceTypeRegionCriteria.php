<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\BalanceType;

use App\Application\Interfaces\Repositories\BalanceType\Criteria\BalanceTypeRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentBalanceTypeRegionCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private BalanceTypeRegionCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('region_id', Ulid::fromString($this->criteria->regionId)->getValueAsBinary());
    }
}
