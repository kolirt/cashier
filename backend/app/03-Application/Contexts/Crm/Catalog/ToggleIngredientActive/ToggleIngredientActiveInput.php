<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ToggleIngredientActive;

final readonly class ToggleIngredientActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
