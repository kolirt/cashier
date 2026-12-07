<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Promotion;

use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentPromotionSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private PromotionSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        // Promotion names are stored as a JSON locale map; a substring match
        // over the raw JSON is sufficient for the back-office search box.
        return $query->where('name', 'like', '%'.$this->criteria->term.'%');
    }
}
