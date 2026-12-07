<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\Shared;

use App\Domain\ShopManagement\Entities\Region\Region;
use App\Shared\DTOs\DtoResponse;

final readonly class RegionResponse extends DtoResponse
{
    /**
     * @param  array<string, string>  $name
     */
    public function __construct(
        public string $id,
        public string $shopId,
        public array $name,
        public bool $isActive,
        public int $sortOrder,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Region $region): self
    {
        return new self(
            id: $region->getId()->getValueAsString(),
            shopId: $region->getShopId()->getValueAsString(),
            name: $region->getName()->toArray(),
            isActive: $region->getIsActive()->getValue(),
            sortOrder: $region->getSortOrder()->getValue(),
            createdAt: $region->getCreatedAt()->format('c'),
            updatedAt: $region->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'shop_id' => $this->shopId,
            'name' => (object) $this->name,
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
