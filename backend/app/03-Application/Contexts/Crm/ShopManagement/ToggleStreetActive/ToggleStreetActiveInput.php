<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ToggleStreetActive;

final readonly class ToggleStreetActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
