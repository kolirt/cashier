<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\CashRegister;

use App\Application\Interfaces\Repositories\CashRegister\Criteria\CashRegisterSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentCashRegisterSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private CashRegisterSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('name', 'like', '%'.$this->criteria->term.'%');
    }
}
