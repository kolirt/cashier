<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Order;

use App\Application\Interfaces\Repositories\Order\Criteria\OrderStatusCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentOrderStatusCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private OrderStatusCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('status', $this->criteria->status);
    }
}
