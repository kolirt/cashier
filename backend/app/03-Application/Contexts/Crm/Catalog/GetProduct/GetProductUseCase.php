<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\GetProduct;

use App\Application\Contexts\Crm\Catalog\Shared\ProductResponse;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetProductUseCase
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetProductInput $input): ProductResponse
    {
        $product = $this->products->find(ProductId::fromString($input->id));

        if (is_null($product)) {
            throw EntityNotFoundException::create('Product', $input->id);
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

        return ProductResponse::fromEntity($product);
    }
}
