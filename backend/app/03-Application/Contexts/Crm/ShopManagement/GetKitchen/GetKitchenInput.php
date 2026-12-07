<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetKitchen;

final readonly class GetKitchenInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
