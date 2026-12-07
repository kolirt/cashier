<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\Shared;

use App\Domain\ShopManagement\Entities\City\City;
use App\Shared\DTOs\DtoResponse;

final readonly class CityResponse extends DtoResponse
{
    /**
     * @param  array<string, string>  $name
     */
    public function __construct(
        public string $id,
        public string $regionId,
        public array $name,
        public bool $isActive,
        public int $sortOrder,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(City $city): self
    {
        return new self(
            id: $city->getId()->getValueAsString(),
            regionId: $city->getRegionId()->getValueAsString(),
            name: $city->getName()->toArray(),
            isActive: $city->getIsActive()->getValue(),
            sortOrder: $city->getSortOrder()->getValue(),
            createdAt: $city->getCreatedAt()->format('c'),
            updatedAt: $city->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->regionId,
            'name' => (object) $this->name,
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
