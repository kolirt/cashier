<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\FiscalCondition;

use App\Application\Interfaces\Repositories\FiscalCondition\Criteria\FiscalConditionShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentFiscalConditionShopCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private FiscalConditionShopCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $binary = array_map(
            fn (string $id) => Ulid::fromString($id)->getValueAsBinary(),
            $this->criteria->shopIds,
        );

        return $query->whereIn('shop_id', $binary);
    }
}
