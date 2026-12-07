<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\Shared;

use App\Domain\ShopManagement\Entities\DeliveryMethod\DeliveryMethod;
use App\Shared\DTOs\DtoResponse;

final readonly class DeliveryMethodResponse extends DtoResponse
{
    /**
     * @param  array<string, string>  $name
     */
    public function __construct(
        public string $id,
        public string $regionId,
        public array $name,
        public string $type,
        public bool $isActive,
        public int $sortOrder,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(DeliveryMethod $deliveryMethod): self
    {
        return new self(
            id: $deliveryMethod->getId()->getValueAsString(),
            regionId: $deliveryMethod->getRegionId()->getValueAsString(),
            name: $deliveryMethod->getName()->toArray(),
            type: $deliveryMethod->getType()->getValue(),
            isActive: $deliveryMethod->getIsActive()->getValue(),
            sortOrder: $deliveryMethod->getSortOrder()->getValue(),
            createdAt: $deliveryMethod->getCreatedAt()->format('c'),
            updatedAt: $deliveryMethod->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->regionId,
            'name' => (object) $this->name,
            'type' => $this->type,
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
