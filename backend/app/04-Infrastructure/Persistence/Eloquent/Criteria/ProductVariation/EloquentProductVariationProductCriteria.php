<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\ProductVariation;

use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationProductCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentProductVariationProductCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ProductVariationProductCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('product_id', Ulid::fromString($this->criteria->productId)->getValueAsBinary());
    }
}
