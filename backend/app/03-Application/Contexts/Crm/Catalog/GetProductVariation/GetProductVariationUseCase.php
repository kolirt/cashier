<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\GetProductVariation;

use App\Application\Contexts\Crm\Catalog\Shared\ProductVariationResponse;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetProductVariationUseCase
{
    public function __construct(
        private ProductVariationRepositoryInterface $productVariations,
        private ProductRepositoryInterface $products,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetProductVariationInput $input): ProductVariationResponse
    {
        $productVariation = $this->productVariations->find(ProductVariationId::fromString($input->id));

        if (is_null($productVariation)) {
            throw EntityNotFoundException::create('ProductVariation', $input->id);
        }

        $product = $this->products->find($productVariation->getProductId());

        if (is_null($product)) {
            throw EntityNotFoundException::create('Product', $productVariation->getProductId()->getValueAsString());
        }

        $region = $this->regions->find($product->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $product->getRegionId()->getValueAsString());
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the region id) satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return ProductVariationResponse::fromEntity($productVariation);
    }
}
