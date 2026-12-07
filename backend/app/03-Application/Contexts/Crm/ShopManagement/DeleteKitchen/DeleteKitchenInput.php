<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeleteKitchen;

final readonly class DeleteKitchenInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
