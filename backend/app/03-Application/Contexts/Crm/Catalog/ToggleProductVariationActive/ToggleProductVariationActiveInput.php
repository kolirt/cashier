<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ToggleProductVariationActive;

final readonly class ToggleProductVariationActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
