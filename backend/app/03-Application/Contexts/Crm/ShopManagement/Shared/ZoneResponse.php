<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\Shared;

use App\Domain\ShopManagement\Entities\Zone\Zone;
use App\Shared\DTOs\DtoResponse;

final readonly class ZoneResponse extends DtoResponse
{
    /**
     * @param  list<list<array{lat: float, lng: float}>>  $paths
     */
    public function __construct(
        public string $id,
        public string $kitchenId,
        public string $name,
        public ?string $color,
        public array $paths,
        public int $deliveryPrice,
        public int $minOrderAmount,
        public ?int $freeDeliveryFrom,
        public bool $isActive,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Zone $zone): self
    {
        return new self(
            id: $zone->getId()->getValueAsString(),
            kitchenId: $zone->getKitchenId()->getValueAsString(),
            name: $zone->getName()->getValue(),
            color: $zone->getColor()?->getValue(),
            paths: $zone->getPaths()->toArray(),
            deliveryPrice: $zone->getDeliveryPrice()->getValue(),
            minOrderAmount: $zone->getMinOrderAmount()->getValue(),
            freeDeliveryFrom: $zone->getFreeDeliveryFrom()?->getValue(),
            isActive: $zone->getIsActive()->getValue(),
            createdAt: $zone->getCreatedAt()->format('c'),
            updatedAt: $zone->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'kitchen_id' => $this->kitchenId,
            'name' => $this->name,
            'color' => $this->color,
            'paths' => $this->paths,
            'delivery_price' => $this->deliveryPrice,
            'min_order_amount' => $this->minOrderAmount,
            'free_delivery_from' => $this->freeDeliveryFrom,
            'is_active' => $this->isActive,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
