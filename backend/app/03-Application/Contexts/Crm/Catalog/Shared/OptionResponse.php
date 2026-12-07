<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\Shared;

use App\Domain\Catalog\Entities\Option\Option;
use App\Shared\DTOs\DtoResponse;

final readonly class OptionResponse extends DtoResponse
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

    public static function fromEntity(Option $option): self
    {
        return new self(
            id: $option->getId()->getValueAsString(),
            regionId: $option->getRegionId()->getValueAsString(),
            name: $option->getName()->toArray(),
            isActive: $option->getIsActive()->getValue(),
            sortOrder: $option->getSortOrder()->getValue(),
            createdAt: $option->getCreatedAt()->format('c'),
            updatedAt: $option->getUpdatedAt()->format('c'),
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
