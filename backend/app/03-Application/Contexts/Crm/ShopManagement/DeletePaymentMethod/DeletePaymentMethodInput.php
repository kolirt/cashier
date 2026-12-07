<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeletePaymentMethod;

final readonly class DeletePaymentMethodInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
