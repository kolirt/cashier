<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\CashRegister;

use App\Application\Interfaces\Repositories\CashRegister\Criteria\CashRegisterIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentCashRegisterIsActiveCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private CashRegisterIsActiveCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('is_active', $this->criteria->isActive);
    }
}
