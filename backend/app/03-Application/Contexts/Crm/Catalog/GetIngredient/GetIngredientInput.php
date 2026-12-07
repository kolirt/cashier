<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\GetIngredient;

final readonly class GetIngredientInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
