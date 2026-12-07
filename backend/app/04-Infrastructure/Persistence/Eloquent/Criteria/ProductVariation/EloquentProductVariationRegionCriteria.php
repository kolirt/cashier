<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\ProductVariation;

use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationRegionCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

final readonly class EloquentProductVariationRegionCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ProductVariationRegionCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $regionId = Ulid::fromString($this->criteria->regionId)->getValueAsBinary();

        return $query->whereIn('product_id', function (QueryBuilder $sub) use ($regionId) {
            $sub->select('id')
                ->from(ProductModel::table())
                ->where('region_id', $regionId);
        });
    }
}
