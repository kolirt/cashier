<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\Shared;

use App\Domain\Catalog\Entities\Category\Category;
use App\Shared\DTOs\DtoResponse;

final readonly class CategoryResponse extends DtoResponse
{
    /**
     * @param  array<string, string>  $name
     */
    public function __construct(
        public string $id,
        public string $regionId,
        public array $name,
        public ?string $image,
        public bool $isActive,
        public int $sortOrder,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Category $category, ?string $image = null): self
    {
        return new self(
            id: $category->getId()->getValueAsString(),
            regionId: $category->getRegionId()->getValueAsString(),
            name: $category->getName()->toArray(),
            image: $image,
            isActive: $category->getIsActive()->getValue(),
            sortOrder: $category->getSortOrder()->getValue(),
            createdAt: $category->getCreatedAt()->format('c'),
            updatedAt: $category->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->regionId,
            'name' => (object) $this->name,
            'image' => $this->image,
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
