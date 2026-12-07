<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Zone;

use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Infrastructure\Persistence\Eloquent\Models\KitchenModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

final readonly class EloquentZoneShopCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ZoneShopCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $shopId = Ulid::fromString($this->criteria->shopId)->getValueAsBinary();

        return $query->whereIn('kitchen_id', function (QueryBuilder $sub) use ($shopId) {
            $sub->select('id')
                ->from(KitchenModel::table())
                ->whereIn('region_id', function (QueryBuilder $regions) use ($shopId) {
                    $regions->select('id')
                        ->from(RegionModel::table())
                        ->where('shop_id', $shopId);
                });
        });
    }
}
