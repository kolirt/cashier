<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Ingredient\Events;

use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Shared\Events\Event;

final readonly class IngredientWasDeleted extends Event
{
    public function __construct(
        public IngredientId $ingredientId,
    ) {
        parent::__construct();
    }
}
