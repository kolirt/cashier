<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Zone;

use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Infrastructure\Persistence\Eloquent\Models\KitchenModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

final readonly class EloquentZoneScopeCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ZoneScopeCriteria $criteria,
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
                $query->orWhereIn('kitchen_id', function (QueryBuilder $sub) use ($regionIds) {
                    $sub->select('id')
                        ->from(KitchenModel::table())
                        ->whereIn('region_id', $regionIds);
                });
            }

            if ($shopIds !== []) {
                $query->orWhereIn('kitchen_id', function (QueryBuilder $sub) use ($shopIds) {
                    $sub->select('id')
                        ->from(KitchenModel::table())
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
