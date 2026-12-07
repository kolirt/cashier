<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeleteDeliveryMethod;

final readonly class DeleteDeliveryMethodInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
