<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\PaymentMethod;

use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentPaymentMethodSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private PaymentMethodSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        // Payment method names are stored as a JSON locale map; a substring
        // match over the raw JSON is sufficient for the back-office search box.
        return $query->where('name', 'like', '%'.$this->criteria->term.'%');
    }
}
