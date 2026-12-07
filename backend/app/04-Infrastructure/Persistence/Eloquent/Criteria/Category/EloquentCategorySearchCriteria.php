<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Category;

use App\Application\Interfaces\Repositories\Category\Criteria\CategorySearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentCategorySearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private CategorySearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        // Category names are stored as a JSON locale map; a substring match over
        // the raw JSON is sufficient for the back-office search box.
        return $query->where('name', 'like', '%'.$this->criteria->term.'%');
    }
}
