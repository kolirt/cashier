<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ToggleRegionActive;

final readonly class ToggleRegionActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
