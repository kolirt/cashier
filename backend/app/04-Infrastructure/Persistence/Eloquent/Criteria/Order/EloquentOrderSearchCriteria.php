<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Order;

use App\Application\Interfaces\Repositories\Order\Criteria\OrderSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentOrderSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private OrderSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $term = '%'.$this->criteria->term.'%';

        return $query->where(function (Builder $query) use ($term) {
            $query->where('customer_phone', 'like', $term)
                ->orWhere('customer_first_name', 'like', $term)
                ->orWhere('frontpad_number', 'like', $term);
        });
    }
}
