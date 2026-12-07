<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\DeliveryMethod;

use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentDeliveryMethodIsActiveCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private DeliveryMethodIsActiveCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('is_active', $this->criteria->isActive);
    }
}
