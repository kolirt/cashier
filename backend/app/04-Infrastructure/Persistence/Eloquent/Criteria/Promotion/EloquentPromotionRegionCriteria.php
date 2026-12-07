<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Promotion;

use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentPromotionRegionCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private PromotionRegionCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('region_id', Ulid::fromString($this->criteria->regionId)->getValueAsBinary());
    }
}
