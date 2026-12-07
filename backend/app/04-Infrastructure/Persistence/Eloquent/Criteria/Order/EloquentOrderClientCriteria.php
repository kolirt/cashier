<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Order;

use App\Application\Interfaces\Repositories\Order\Criteria\OrderClientCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentOrderClientCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private OrderClientCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('client_id', Ulid::fromString($this->criteria->clientId)->getValueAsBinary());
    }
}
