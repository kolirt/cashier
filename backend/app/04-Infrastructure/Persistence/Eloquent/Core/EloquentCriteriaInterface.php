<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Core;

use Illuminate\Database\Eloquent\Builder;

interface EloquentCriteriaInterface
{
    public function apply(Builder $query): Builder;
}
