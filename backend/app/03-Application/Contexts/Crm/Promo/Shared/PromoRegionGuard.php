<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\Shared;

use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\Exceptions\EntityNotFoundException;
use Illuminate\Validation\ValidationException;

/**
 * Referential-integrity guard for promo id inputs: every referenced record
 * must exist (404 otherwise) and belong to the same region as the promotion
 * or discount being created/updated (422 otherwise).
 */
final readonly class PromoRegionGuard
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private ProductVariationRepositoryInterface $productVariations,
        private ProductRepositoryInterface $products,
    ) {}

    /**
     * @param  list<string>  $categoryIds
     */
    public function ensureCategories(array $categoryIds, RegionId $regionId): void
    {
        foreach ($categoryIds as $index => $categoryId) {
            $category = $this->categories->find(CategoryId::fromString($categoryId));

            if (is_null($category)) {
                throw EntityNotFoundException::create('Category', $categoryId);
            }

            if (!$category->getRegionId()->equals($regionId)) {
                throw ValidationException::withMessages([
                    "category_ids.{$index}" => __('promo.region_mismatch', [
                        'entity' => __('promo.entity.category'),
                        'id' => $categoryId,
                    ]),
                ]);
            }
        }
    }

    public function ensureVariation(string $productVariationId, RegionId $regionId): void
    {
        $productVariation = $this->productVariations->find(ProductVariationId::fromString($productVariationId));

        if (is_null($productVariation)) {
            throw EntityNotFoundException::create('ProductVariation', $productVariationId);
        }

        $product = $this->products->find($productVariation->getProductId());

        if (is_null($product)) {
            throw EntityNotFoundException::create('Product', $productVariation->getProductId()->getValueAsString());
        }

        if (!$product->getRegionId()->equals($regionId)) {
            throw ValidationException::withMessages([
                'product_variation_id' => __('promo.region_mismatch', [
                    'entity' => __('promo.entity.variation'),
                    'id' => $productVariationId,
                ]),
            ]);
        }
    }

    /**
     * @param  list<string>  $productIds
     */
    public function ensureProducts(array $productIds, RegionId $regionId): void
    {
        foreach ($productIds as $index => $productId) {
            $product = $this->products->find(ProductId::fromString($productId));

            if (is_null($product)) {
                throw EntityNotFoundException::create('Product', $productId);
            }

            if (!$product->getRegionId()->equals($regionId)) {
                throw ValidationException::withMessages([
                    "product_ids.{$index}" => __('promo.region_mismatch', [
                        'entity' => __('promo.entity.product'),
                        'id' => $productId,
                    ]),
                ]);
            }
        }
    }
}
