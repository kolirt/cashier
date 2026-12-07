<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Page;

use App\Application\Interfaces\Repositories\Page\Criteria\PageShopCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentPageShopCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private PageShopCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('shop_id', Ulid::fromString($this->criteria->shopId)->getValueAsBinary());
    }
}
