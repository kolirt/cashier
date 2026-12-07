<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Discount;

use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountVariationCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentDiscountVariationCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private DiscountVariationCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where(
            'product_variation_id',
            Ulid::fromString($this->criteria->productVariationId)->getValueAsBinary(),
        );
    }
}
