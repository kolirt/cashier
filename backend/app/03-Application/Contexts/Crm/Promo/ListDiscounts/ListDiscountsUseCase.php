<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\ListDiscounts;

use App\Application\Contexts\Crm\Promo\ListDiscounts\Response\DiscountListResponse;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountIsActiveCriteria;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountRegionCriteria;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountScopeCriteria;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountShopCriteria;
use App\Application\Interfaces\Repositories\Discount\Criteria\DiscountVariationCriteria;
use App\Application\Interfaces\Repositories\Discount\DiscountRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListDiscountsUseCase
{
    public function __construct(
        private DiscountRepositoryInterface $discounts,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListDiscountsQuery $query): DiscountListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A discount is visible when the user may see its region OR its
        // region's shop. `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Promo,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::Promo,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Promo->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->discounts
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new DiscountScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new DiscountRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new DiscountShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->productVariationId),
                fn () => new DiscountVariationCriteria((string) $query->productVariationId),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new DiscountIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return DiscountListResponse::fromResult($result);
    }
}
