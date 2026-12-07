<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Zone;

use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneKitchenCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentZoneKitchenCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ZoneKitchenCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('kitchen_id', Ulid::fromString($this->criteria->kitchenId)->getValueAsBinary());
    }
}
