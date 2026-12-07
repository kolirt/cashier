<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\Shared;

use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Shared\DTOs\DtoResponse;

final readonly class KitchenResponse extends DtoResponse
{
    /**
     * @param  array{lat: float, lon: float}|null  $coordinates
     */
    public function __construct(
        public string $id,
        public string $regionId,
        public string $name,
        public ?int $frontpadAffiliate,
        public ?int $frontpadPoint,
        public ?string $glovoStoreId,
        public ?string $address,
        public ?array $coordinates,
        public bool $isActive,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Kitchen $kitchen): self
    {
        return new self(
            id: $kitchen->getId()->getValueAsString(),
            regionId: $kitchen->getRegionId()->getValueAsString(),
            name: $kitchen->getName()->getValue(),
            frontpadAffiliate: $kitchen->getFrontpadAffiliate()?->getValue(),
            frontpadPoint: $kitchen->getFrontpadPoint()?->getValue(),
            glovoStoreId: $kitchen->getGlovoStoreId()?->getValue(),
            address: $kitchen->getAddress()?->getValue(),
            coordinates: $kitchen->getCoordinates()?->toArray(),
            isActive: $kitchen->getIsActive()->getValue(),
            createdAt: $kitchen->getCreatedAt()->format('c'),
            updatedAt: $kitchen->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->regionId,
            'name' => $this->name,
            'frontpad_affiliate' => $this->frontpadAffiliate,
            'frontpad_point' => $this->frontpadPoint,
            'glovo_store_id' => $this->glovoStoreId,
            'address' => $this->address,
            'coordinates' => is_null($this->coordinates) ? null : (object) $this->coordinates,
            'is_active' => $this->isActive,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
