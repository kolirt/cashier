<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Promocode;

use App\Application\Interfaces\Repositories\Promocode\Criteria\PromocodeIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentPromocodeIsActiveCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private PromocodeIsActiveCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('is_active', $this->criteria->isActive);
    }
}
