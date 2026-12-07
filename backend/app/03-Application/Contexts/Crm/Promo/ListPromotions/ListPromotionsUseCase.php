<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\ListPromotions;

use App\Application\Contexts\Crm\Promo\ListPromotions\Response\PromotionListResponse;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionRegionCriteria;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionScopeCriteria;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionSearchCriteria;
use App\Application\Interfaces\Repositories\Promotion\Criteria\PromotionShopCriteria;
use App\Application\Interfaces\Repositories\Promotion\PromotionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListPromotionsUseCase
{
    public function __construct(
        private PromotionRepositoryInterface $promotions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListPromotionsQuery $query): PromotionListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A promotion is visible when the user may see its region OR its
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

        $result = $this->promotions
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new PromotionScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new PromotionRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new PromotionShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new PromotionSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new PromotionIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return PromotionListResponse::fromResult($result);
    }
}
