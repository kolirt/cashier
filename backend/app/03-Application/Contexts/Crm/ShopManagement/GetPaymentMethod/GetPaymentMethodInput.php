<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetPaymentMethod;

final readonly class GetPaymentMethodInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
