<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Client;

use App\Application\Interfaces\Repositories\Client\Criteria\ClientScopeCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentClientScopeCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private ClientScopeCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $shopIds = array_map(
            static fn (string $id) => Ulid::fromString($id)->getValueAsBinary(),
            $this->criteria->shopIds,
        );

        if ($shopIds === []) {
            return $query->whereRaw('0 = 1');
        }

        return $query->whereIn('shop_id', $shopIds);
    }
}
