<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\Shared;

use App\Domain\Catalog\Entities\Tag\Tag;
use App\Shared\DTOs\DtoResponse;

final readonly class TagResponse extends DtoResponse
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

    public static function fromEntity(Tag $tag): self
    {
        return new self(
            id: $tag->getId()->getValueAsString(),
            regionId: $tag->getRegionId()->getValueAsString(),
            name: $tag->getName()->toArray(),
            isActive: $tag->getIsActive()->getValue(),
            sortOrder: $tag->getSortOrder()->getValue(),
            createdAt: $tag->getCreatedAt()->format('c'),
            updatedAt: $tag->getUpdatedAt()->format('c'),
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
