<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ToggleZoneActive;

final readonly class ToggleZoneActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
