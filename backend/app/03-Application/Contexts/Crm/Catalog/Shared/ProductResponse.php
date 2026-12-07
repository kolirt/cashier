<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\Shared;

use App\Domain\Catalog\Entities\Product\Product;
use App\Shared\DTOs\DtoResponse;

final readonly class ProductResponse extends DtoResponse
{
    /**
     * @param  array<string, string>  $name
     * @param  ?array<string, string>  $description
     * @param  list<string>  $tagIds
     * @param  list<string>  $ingredientIds
     * @param  list<string>  $optionIds
     */
    public function __construct(
        public string $id,
        public string $regionId,
        public ?string $categoryId,
        public array $name,
        public ?array $description,
        public ?string $image,
        public bool $isActive,
        public int $sortOrder,
        public array $tagIds,
        public array $ingredientIds,
        public array $optionIds,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Product $product, ?string $image = null): self
    {
        return new self(
            id: $product->getId()->getValueAsString(),
            regionId: $product->getRegionId()->getValueAsString(),
            categoryId: $product->getCategoryId()?->getValueAsString(),
            name: $product->getName()->toArray(),
            description: $product->getDescription()?->toArray(),
            image: $image,
            isActive: $product->getIsActive()->getValue(),
            sortOrder: $product->getSortOrder()->getValue(),
            tagIds: array_map(fn ($id) => $id->getValueAsString(), $product->getTagIds()),
            ingredientIds: array_map(fn ($id) => $id->getValueAsString(), $product->getIngredientIds()),
            optionIds: array_map(fn ($id) => $id->getValueAsString(), $product->getOptionIds()),
            createdAt: $product->getCreatedAt()->format('c'),
            updatedAt: $product->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->regionId,
            'category_id' => $this->categoryId,
            'name' => (object) $this->name,
            'description' => is_null($this->description) ? null : (object) $this->description,
            'image' => $this->image,
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
            'tag_ids' => $this->tagIds,
            'ingredient_ids' => $this->ingredientIds,
            'option_ids' => $this->optionIds,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
