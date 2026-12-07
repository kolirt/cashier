<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\DeleteProductVariation;

final readonly class DeleteProductVariationInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
