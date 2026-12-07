<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Street;

use App\Application\Interfaces\Repositories\Street\Criteria\StreetCityCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentStreetCityCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private StreetCityCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('city_id', Ulid::fromString($this->criteria->cityId)->getValueAsBinary());
    }
}
