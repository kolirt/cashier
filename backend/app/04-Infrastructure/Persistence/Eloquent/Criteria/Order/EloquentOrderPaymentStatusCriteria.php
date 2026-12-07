<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Order;

use App\Application\Interfaces\Repositories\Order\Criteria\OrderPaymentStatusCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentOrderPaymentStatusCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private OrderPaymentStatusCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('payment_status', $this->criteria->paymentStatus);
    }
}
