<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\PaymentMethod;

use App\Application\Interfaces\Repositories\PaymentMethod\Criteria\PaymentMethodShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

final readonly class EloquentPaymentMethodShopCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private PaymentMethodShopCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $shopId = Ulid::fromString($this->criteria->shopId)->getValueAsBinary();

        return $query->whereIn('region_id', function (QueryBuilder $sub) use ($shopId) {
            $sub->select('id')
                ->from(RegionModel::table())
                ->where('shop_id', $shopId);
        });
    }
}
