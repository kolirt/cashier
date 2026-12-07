<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ListProducts;

use App\Application\Contexts\Crm\Catalog\ListProducts\Response\ProductListResponse;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductCategoryCriteria;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductIsActiveCriteria;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductRegionCriteria;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductScopeCriteria;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductSearchCriteria;
use App\Application\Interfaces\Repositories\Product\Criteria\ProductShopCriteria;
use App\Application\Interfaces\Repositories\Product\ProductRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListProductsUseCase
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListProductsQuery $query): ProductListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A product is visible when the user may see its region OR its
        // region's shop. `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Catalog,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::Catalog,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Catalog->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->products
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new ProductScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new ProductRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new ProductShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->categoryId),
                fn () => new ProductCategoryCriteria((string) $query->categoryId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new ProductSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new ProductIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return ProductListResponse::fromResult($result);
    }
}
