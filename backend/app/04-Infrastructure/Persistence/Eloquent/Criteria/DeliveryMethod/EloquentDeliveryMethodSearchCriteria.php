<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\DeliveryMethod;

use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentDeliveryMethodSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private DeliveryMethodSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        // Delivery method names are stored as a JSON locale map; a substring
        // match over the raw JSON is sufficient for the back-office search box.
        return $query->where('name', 'like', '%'.$this->criteria->term.'%');
    }
}
