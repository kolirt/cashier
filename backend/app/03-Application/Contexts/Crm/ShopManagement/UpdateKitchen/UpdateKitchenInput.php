<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\UpdateKitchen;

final readonly class UpdateKitchenInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
        public string $name,
        public ?int $frontpadAffiliate,
        public ?int $frontpadPoint,
        public ?string $glovoStoreId,
        public ?string $address,
        public ?float $lat,
        public ?float $lon,
    ) {}
}
