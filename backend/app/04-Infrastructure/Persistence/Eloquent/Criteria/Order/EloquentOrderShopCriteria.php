<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Order;

use App\Application\Interfaces\Repositories\Order\Criteria\OrderShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentOrderShopCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private OrderShopCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('shop_id', Ulid::fromString($this->criteria->shopId)->getValueAsBinary());
    }
}
