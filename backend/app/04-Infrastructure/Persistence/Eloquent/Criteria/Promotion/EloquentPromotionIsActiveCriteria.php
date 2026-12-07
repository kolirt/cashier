<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Promotion;

use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentPromotionIsActiveCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private PromotionIsActiveCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('is_active', $this->criteria->isActive);
    }
}
