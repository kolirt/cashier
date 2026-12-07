<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Entities\Product\Contexts;

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Domain\Catalog\Entities\Option\ValueObjects\OptionId;
use App\Domain\Catalog\Entities\Product\Events\ProductWasCreated;
use App\Domain\Catalog\Entities\Product\Events\ProductWasDeleted;
use App\Domain\Catalog\Entities\Product\Events\ProductWasUpdated;
use App\Domain\Catalog\Entities\Product\Product;
use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;

final readonly class ProductCrmContext
{
    public function __construct(
        private Product $product,
    ) {}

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
        $product = Product::create(
            regionId: $regionId,
            categoryId: $categoryId,
            name: $name,
            description: $description,
            isActive: $isActive,
            sortOrder: $sortOrder,
            tagIds: $tagIds,
            ingredientIds: $ingredientIds,
            optionIds: $optionIds,
        );

        $product->recordEvent(new ProductWasCreated($product));

        return new self($product);
    }

    public function rename(TranslatableString $name): self
    {
        $this->product->changeName($name);
        $this->product->guard();

        return $this;
    }

    public function redescribe(?TranslatableString $description): self
    {
        $this->product->changeDescription($description);

        return $this;
    }

    public function recategorize(?CategoryId $categoryId): self
    {
        $this->product->changeCategoryId($categoryId);

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->product->changeIsActive($isActive);

        return $this;
    }

    public function reorder(SortOrder $sortOrder): self
    {
        $this->product->changeSortOrder($sortOrder);

        return $this;
    }

    /**
     * @param  list<TagId>  $tagIds
     */
    public function syncTags(array $tagIds): self
    {
        $this->product->changeTagIds($tagIds);

        return $this;
    }

    /**
     * @param  list<IngredientId>  $ingredientIds
     */
    public function syncIngredients(array $ingredientIds): self
    {
        $this->product->changeIngredientIds($ingredientIds);

        return $this;
    }

    /**
     * @param  list<OptionId>  $optionIds
     */
    public function syncOptions(array $optionIds): self
    {
        $this->product->changeOptionIds($optionIds);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->product->recordEvent(new ProductWasUpdated($this->product));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->product->recordEvent(new ProductWasDeleted($this->product->getId()));

        return $this;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }
}
