<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Street;

use App\Application\Interfaces\Repositories\Street\Criteria\StreetShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Infrastructure\Persistence\Eloquent\Models\CityModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

final readonly class EloquentStreetShopCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private StreetShopCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $shopId = Ulid::fromString($this->criteria->shopId)->getValueAsBinary();

        return $query->whereIn('city_id', function (QueryBuilder $sub) use ($shopId) {
            $sub->select('id')
                ->from(CityModel::table())
                ->whereIn('region_id', function (QueryBuilder $regions) use ($shopId) {
                    $regions->select('id')
                        ->from(RegionModel::table())
                        ->where('shop_id', $shopId);
                });
        });
    }
}
