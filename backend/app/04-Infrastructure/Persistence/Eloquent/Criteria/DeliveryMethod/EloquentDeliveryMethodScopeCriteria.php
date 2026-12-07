<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\DeliveryMethod;

use App\Application\Interfaces\Repositories\DeliveryMethod\Criteria\DeliveryMethodScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

final readonly class EloquentDeliveryMethodScopeCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private DeliveryMethodScopeCriteria $criteria,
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
                $query->orWhereIn('region_id', $regionIds);
            }

            if ($shopIds !== []) {
                $query->orWhereIn('region_id', function (QueryBuilder $sub) use ($shopIds) {
                    $sub->select('id')
                        ->from(RegionModel::table())
                        ->whereIn('shop_id', $shopIds);
                });
            }
        });
    }
}
