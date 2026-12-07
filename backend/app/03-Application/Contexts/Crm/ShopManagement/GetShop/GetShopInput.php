<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetShop;

final readonly class GetShopInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
