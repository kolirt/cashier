<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Product;

use App\Application\Interfaces\Repositories\Product\Criteria\ProductSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentProductSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ProductSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        // Product names are stored as a JSON locale map; a substring match over
        // the raw JSON is sufficient for the back-office search box.
        return $query->where('name', 'like', '%'.$this->criteria->term.'%');
    }
}
