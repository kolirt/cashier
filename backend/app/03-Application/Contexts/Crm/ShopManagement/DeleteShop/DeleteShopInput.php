<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeleteShop;

final readonly class DeleteShopInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
