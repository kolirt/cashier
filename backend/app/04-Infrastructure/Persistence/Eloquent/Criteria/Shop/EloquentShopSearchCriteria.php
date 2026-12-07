<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Shop;

use App\Application\Interfaces\Repositories\Shop\Criteria\ShopSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentShopSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ShopSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $term = '%'.$this->criteria->term.'%';

        return $query->where(function (Builder $query) use ($term) {
            $query->where('name', 'like', $term)
                ->orWhere('domain', 'like', $term);
        });
    }
}
