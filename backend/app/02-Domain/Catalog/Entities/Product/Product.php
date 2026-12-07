<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Product;

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Domain\Catalog\Entities\Option\ValueObjects\OptionId;
use App\Domain\Catalog\Entities\Product\Traits\ProductGuards;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\Entities\Entity;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

final class Product extends Entity
{
    use ProductGuards;

    /**
     * @param  list<TagId>  $tagIds
     * @param  list<IngredientId>  $ingredientIds
     * @param  list<OptionId>  $optionIds
     */
    public function __construct(
        protected ProductId $id,
        protected RegionId $regionId,
        protected ?CategoryId $categoryId,
        protected TranslatableString $name,
        protected ?TranslatableString $description,
        protected IsActive $isActive,
        protected SortOrder $sortOrder,
        protected array $tagIds,
        protected array $ingredientIds,
        protected array $optionIds,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    /**
     * @param  list<TagId>  $tagIds
     * @param  list<IngredientId>  $ingredientIds
     * @param  list<OptionId>  $optionIds
     */
    public static function create(
        RegionId $regionId,
        ?CategoryId $categoryId,
        TranslatableString $name,
        ?TranslatableString $description,
        IsActive $isActive,
        SortOrder $sortOrder,
        array $tagIds,
        array $ingredientIds,
        array $optionIds,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: ProductId::generate(),
            regionId: $regionId,
            categoryId: $categoryId,
            name: $name,
            description: $description,
            isActive: $isActive,
            sortOrder: $sortOrder,
            tagIds: $tagIds,
            ingredientIds: $ingredientIds,
            optionIds: $optionIds,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    protected function changeable(): array
    {
        return ['name', 'description', 'categoryId', 'isActive', 'sortOrder', 'tagIds', 'ingredientIds', 'optionIds'];
    }
}
