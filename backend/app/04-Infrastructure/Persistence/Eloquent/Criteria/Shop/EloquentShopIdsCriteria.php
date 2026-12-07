<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Shop;

use App\Application\Interfaces\Repositories\Shop\Criteria\ShopIdsCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentShopIdsCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ShopIdsCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $binaryIds = array_map(
            static fn (string $id) => Ulid::fromString($id)->getValueAsBinary(),
            $this->criteria->ids,
        );

        return $query->whereIn('id', $binaryIds);
    }
}
