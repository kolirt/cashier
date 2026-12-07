<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Order;

use App\Application\Interfaces\Repositories\Order\Criteria\OrderScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentOrderScopeCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private OrderScopeCriteria $criteria,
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

            if ($shopIds !== []) {
                $query->orWhereIn('shop_id', $shopIds);
            }

            if ($regionIds !== []) {
                $query->orWhereIn('region_id', $regionIds);
            }
        });
    }
}
