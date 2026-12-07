<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Storefront\GetCatalog;

use App\Application\Interfaces\Repositories\Category\CategoryRepositoryInterface;
use App\Application\Interfaces\Repositories\Category\Criteria\CategoryIsActiveCriteria;
use App\Application\Interfaces\Repositories\Category\Criteria\CategoryRegionCriteria;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductIsActiveCriteria;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductRegionCriteria;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationIsActiveCriteria;
use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationRegionCriteria;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionShopCriteria;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Domain\Catalog\Entities\Category\Category;
use App\Domain\Catalog\Entities\Product\Product;
use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Domain\ShopManagement\Entities\Region\Region;

/**
 * The public storefront menu: active categories, products and their variations
 * for every active region of the shop, with translations preserved as locale
 * maps.
 */
final readonly class GetCatalogUseCase
{
    public function __construct(
        private RegionRepositoryInterface $regions,
        private CategoryRepositoryInterface $categories,
        private ProductRepositoryInterface $products,
        private ProductVariationRepositoryInterface $variations,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(string $shopId): array
    {
        $regions = $this->regions
            ->withCriteria(new RegionShopCriteria($shopId))
            ->withCriteria(new RegionIsActiveCriteria(true))
            ->get();

        return [
            'regions' => array_map(fn (Region $region) => $this->regionCatalog($region), $regions),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function regionCatalog(Region $region): array
    {
        $regionId = $region->getId()->getValueAsString();

        $variationsByProduct = [];

        foreach (
            $this->variations
                ->withCriteria(new ProductVariationRegionCriteria($regionId))
                ->withCriteria(new ProductVariationIsActiveCriteria(true))
                ->get() as $variation
        ) {
            /** @var ProductVariation $variation */
            $variationsByProduct[$variation->getProductId()->getValueAsString()][] = [
                'id' => $variation->getId()->getValueAsString(),
                'price' => $variation->getPrice()->getValue(),
                'weight' => $variation->getWeight()?->getValue(),
            ];
        }

        $categories = array_map(
            fn (Category $category) => [
                'id' => $category->getId()->getValueAsString(),
                'name' => $category->getName()->toArray(),
            ],
            $this->categories
                ->withCriteria(new CategoryRegionCriteria($regionId))
                ->withCriteria(new CategoryIsActiveCriteria(true))
                ->get(),
        );

        $products = array_map(
            fn (Product $product) => [
                'id' => $product->getId()->getValueAsString(),
                'category_id' => $product->getCategoryId()?->getValueAsString(),
                'name' => $product->getName()->toArray(),
                'description' => $product->getDescription()?->toArray(),
                'variations' => $variationsByProduct[$product->getId()->getValueAsString()] ?? [],
            ],
            $this->products
                ->withCriteria(new ProductRegionCriteria($regionId))
                ->withCriteria(new ProductIsActiveCriteria(true))
                ->get(),
        );

        return [
            'id' => $regionId,
            'name' => $region->getName()->toArray(),
            'categories' => $categories,
            'products' => $products,
        ];
    }
}
