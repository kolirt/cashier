<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\DeleteIngredient;

final readonly class DeleteIngredientInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
