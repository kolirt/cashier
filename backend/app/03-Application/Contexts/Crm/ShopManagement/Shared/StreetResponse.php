<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\Shared;

use App\Domain\ShopManagement\Entities\Street\Street;
use App\Shared\DTOs\DtoResponse;

final readonly class StreetResponse extends DtoResponse
{
    /**
     * @param  array<string, string>  $name
     */
    public function __construct(
        public string $id,
        public string $cityId,
        public array $name,
        public bool $isActive,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Street $street): self
    {
        return new self(
            id: $street->getId()->getValueAsString(),
            cityId: $street->getCityId()->getValueAsString(),
            name: $street->getName()->toArray(),
            isActive: $street->getIsActive()->getValue(),
            createdAt: $street->getCreatedAt()->format('c'),
            updatedAt: $street->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'city_id' => $this->cityId,
            'name' => (object) $this->name,
            'is_active' => $this->isActive,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
