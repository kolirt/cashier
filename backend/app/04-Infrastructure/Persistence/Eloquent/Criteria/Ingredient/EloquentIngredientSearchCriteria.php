<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Ingredient;

use App\Application\Interfaces\Repositories\Ingredient\Criteria\IngredientSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentIngredientSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private IngredientSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        // Ingredient names are stored as a JSON locale map; a substring match over
        // the raw JSON is sufficient for the back-office search box.
        return $query->where('name', 'like', '%'.$this->criteria->term.'%');
    }
}
