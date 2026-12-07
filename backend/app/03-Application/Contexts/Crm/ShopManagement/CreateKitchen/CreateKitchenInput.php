<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreateKitchen;

final readonly class CreateKitchenInput
{
    public function __construct(
        public string $actingUserId,
        public string $regionId,
        public string $name,
        public ?int $frontpadAffiliate,
        public ?int $frontpadPoint,
        public ?string $glovoStoreId,
        public ?string $address,
        public ?float $lat,
        public ?float $lon,
        public bool $isActive,
    ) {}
}
