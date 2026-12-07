<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\TogglePaymentMethodActive;

final readonly class TogglePaymentMethodActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
