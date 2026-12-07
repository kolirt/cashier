<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ToggleKitchenActive;

final readonly class ToggleKitchenActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
