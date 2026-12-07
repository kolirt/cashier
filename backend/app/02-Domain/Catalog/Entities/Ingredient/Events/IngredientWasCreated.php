<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Ingredient\Events;

use App\Domain\Catalog\Entities\Ingredient\Ingredient;
use App\Shared\Events\Event;

final readonly class IngredientWasCreated extends Event
{
    public function __construct(
        public Ingredient $ingredient,
    ) {
        parent::__construct();
    }
}
