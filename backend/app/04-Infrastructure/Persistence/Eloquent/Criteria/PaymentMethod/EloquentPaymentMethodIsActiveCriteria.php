<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\PaymentMethod;

use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentPaymentMethodIsActiveCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private PaymentMethodIsActiveCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('is_active', $this->criteria->isActive);
    }
}
