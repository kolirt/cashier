<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Page;

use App\Application\Interfaces\Repositories\Page\Criteria\PageScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentPageScopeCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private PageScopeCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $shopIds = array_map(
            static fn (string $id) => Ulid::fromString($id)->getValueAsBinary(),
            $this->criteria->shopIds,
        );

        return $query->whereIn('shop_id', $shopIds);
    }
}
