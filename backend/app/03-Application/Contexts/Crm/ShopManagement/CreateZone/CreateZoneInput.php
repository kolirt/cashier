<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreateZone;

final readonly class CreateZoneInput
{
    /**
     * @param  list<list<array{lat: float, lng: float}>>  $paths
     */
    public function __construct(
        public string $actingUserId,
        public string $kitchenId,
        public string $name,
        public ?string $color,
        public array $paths,
        public int $deliveryPrice,
        public int $minOrderAmount,
        public ?int $freeDeliveryFrom,
        public bool $isActive,
    ) {}
}
