<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ToggleDeliveryMethodActive;

final readonly class ToggleDeliveryMethodActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
