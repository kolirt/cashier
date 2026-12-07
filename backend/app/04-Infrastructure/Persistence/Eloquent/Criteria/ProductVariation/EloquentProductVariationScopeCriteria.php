<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\ProductVariation;

use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

final readonly class EloquentProductVariationScopeCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ProductVariationScopeCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $shopIds = array_map(
            static fn (string $id) => Ulid::fromString($id)->getValueAsBinary(),
            $this->criteria->shopIds,
        );
        $regionIds = array_map(
            static fn (string $id) => Ulid::fromString($id)->getValueAsBinary(),
            $this->criteria->regionIds,
        );

        return $query->whereIn('product_id', function (QueryBuilder $sub) use ($shopIds, $regionIds) {
            $sub->select('id')
                ->from(ProductModel::table())
                ->where(function (QueryBuilder $sub) use ($shopIds, $regionIds) {
                    $sub->whereRaw('0 = 1');

                    if ($regionIds !== []) {
                        $sub->orWhereIn('region_id', $regionIds);
                    }

                    if ($shopIds !== []) {
                        $sub->orWhereIn('region_id', function (QueryBuilder $sub) use ($shopIds) {
                            $sub->select('id')
                                ->from(RegionModel::table())
                                ->whereIn('shop_id', $shopIds);
                        });
                    }
                });
        });
    }
}
