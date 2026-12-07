<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Page;

use App\Application\Interfaces\Repositories\Page\Criteria\PageSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentPageSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private PageSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        $term = $this->criteria->term;

        return $query->where(function (Builder $query) use ($term) {
            $query->where('title', 'like', '%'.$term.'%')
                ->orWhere('key', 'like', '%'.$term.'%');
        });
    }
}
