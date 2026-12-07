<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\Shared;

use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Ingredient\IngredientRepositoryInterface;
use App\Application\Interfaces\Repositories\Option\OptionRepositoryInterface;
use App\Application\Interfaces\Repositories\Tag\TagRepositoryInterface;
use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Domain\Catalog\Entities\Option\ValueObjects\OptionId;
use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\Exceptions\EntityNotFoundException;
use Illuminate\Validation\ValidationException;

/**
 * Referential-integrity guard for catalog id inputs: every referenced record
 * must exist (404 otherwise) and belong to the same region as the product
 * being created/updated (422 otherwise).
 */
final readonly class CatalogRegionGuard
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private TagRepositoryInterface $tags,
        private IngredientRepositoryInterface $ingredients,
        private OptionRepositoryInterface $options,
    ) {}

    public function ensureCategory(?string $categoryId, RegionId $regionId): void
    {
        if (is_null($categoryId)) {
            return;
        }

        $category = $this->categories->find(CategoryId::fromString($categoryId));

        if (is_null($category)) {
            throw EntityNotFoundException::create('Category', $categoryId);
        }

        if (!$category->getRegionId()->equals($regionId)) {
            throw ValidationException::withMessages([
                'category_id' => __('catalog.region_mismatch', [
                    'entity' => __('catalog.entity.category'),
                    'id' => $categoryId,
                ]),
            ]);
        }
    }

    /**
     * @param  list<string>  $tagIds
     */
    public function ensureTags(array $tagIds, RegionId $regionId): void
    {
        foreach ($tagIds as $index => $tagId) {
            $tag = $this->tags->find(TagId::fromString($tagId));

            if (is_null($tag)) {
                throw EntityNotFoundException::create('Tag', $tagId);
            }

            if (!$tag->getRegionId()->equals($regionId)) {
                throw ValidationException::withMessages([
                    "tag_ids.{$index}" => __('catalog.region_mismatch', [
                        'entity' => __('catalog.entity.tag'),
                        'id' => $tagId,
                    ]),
                ]);
            }
        }
    }

    /**
     * @param  list<string>  $ingredientIds
     */
    public function ensureIngredients(array $ingredientIds, RegionId $regionId): void
    {
        foreach ($ingredientIds as $index => $ingredientId) {
            $ingredient = $this->ingredients->find(IngredientId::fromString($ingredientId));

            if (is_null($ingredient)) {
                throw EntityNotFoundException::create('Ingredient', $ingredientId);
            }

            if (!$ingredient->getRegionId()->equals($regionId)) {
                throw ValidationException::withMessages([
                    "ingredient_ids.{$index}" => __('catalog.region_mismatch', [
                        'entity' => __('catalog.entity.ingredient'),
                        'id' => $ingredientId,
                    ]),
                ]);
            }
        }
    }

    /**
     * @param  list<string>  $optionIds
     */
    public function ensureOptions(array $optionIds, RegionId $regionId): void
    {
        foreach ($optionIds as $index => $optionId) {
            $option = $this->options->find(OptionId::fromString($optionId));

            if (is_null($option)) {
                throw EntityNotFoundException::create('Option', $optionId);
            }

            if (!$option->getRegionId()->equals($regionId)) {
                throw ValidationException::withMessages([
                    "option_ids.{$index}" => __('catalog.region_mismatch', [
                        'entity' => __('catalog.entity.option'),
                        'id' => $optionId,
                    ]),
                ]);
            }
        }
    }
}
