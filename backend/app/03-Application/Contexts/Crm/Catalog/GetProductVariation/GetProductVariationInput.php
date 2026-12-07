<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\GetProductVariation;

final readonly class GetProductVariationInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
