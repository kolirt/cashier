<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetDeliveryMethod;

final readonly class GetDeliveryMethodInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
