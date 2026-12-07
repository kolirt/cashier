<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Product;

use App\Application\Interfaces\Repositories\Product\Criteria\ProductCategoryCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentProductCategoryCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ProductCategoryCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('category_id', Ulid::fromString($this->criteria->categoryId)->getValueAsBinary());
    }
}
