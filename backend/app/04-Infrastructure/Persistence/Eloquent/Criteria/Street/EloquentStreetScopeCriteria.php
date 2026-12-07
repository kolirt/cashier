<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Street;

use App\Application\Interfaces\Repositories\Street\Criteria\StreetScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Infrastructure\Persistence\Eloquent\Models\CityModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

final readonly class EloquentStreetScopeCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private StreetScopeCriteria $criteria,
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

        return $query->where(function (Builder $query) use ($shopIds, $regionIds) {
            $query->whereRaw('0 = 1');

            if ($regionIds !== []) {
                $query->orWhereIn('city_id', function (QueryBuilder $sub) use ($regionIds) {
                    $sub->select('id')
                        ->from(CityModel::table())
                        ->whereIn('region_id', $regionIds);
                });
            }

            if ($shopIds !== []) {
                $query->orWhereIn('city_id', function (QueryBuilder $sub) use ($shopIds) {
                    $sub->select('id')
                        ->from(CityModel::table())
                        ->whereIn('region_id', function (QueryBuilder $regions) use ($shopIds) {
                            $regions->select('id')
                                ->from(RegionModel::table())
                                ->whereIn('shop_id', $shopIds);
                        });
                });
            }
        });
    }
}
