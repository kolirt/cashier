<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ListProductVariations;

use App\Application\Contexts\Crm\Catalog\ListProductVariations\Response\ProductVariationListResponse;
use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationIsActiveCriteria;
use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationProductCriteria;
use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationRegionCriteria;
use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationScopeCriteria;
use App\Application\Interfaces\Repositories\ProductVariation\Criteria\ProductVariationShopCriteria;
use App\Application\Interfaces\Repositories\ProductVariation\ProductVariationRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListProductVariationsUseCase
{
    public function __construct(
        private ProductVariationRepositoryInterface $productVariations,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListProductVariationsQuery $query): ProductVariationListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A product variation is visible when the user may see its product's
        // region OR that region's shop. `null` from either helper means
        // unrestricted access.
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

        $result = $this->productVariations
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new ProductVariationScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->productId),
                fn () => new ProductVariationProductCriteria((string) $query->productId),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new ProductVariationRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new ProductVariationShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new ProductVariationIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return ProductVariationListResponse::fromResult($result);
    }
}
