<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListZones;

use App\Application\Contexts\Crm\ShopManagement\ListZones\Response\ZoneListResponse;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneIsActiveCriteria;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneKitchenCriteria;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneScopeCriteria;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneSearchCriteria;
use App\Application\Interfaces\Repositories\Zone\Criteria\ZoneShopCriteria;
use App\Application\Interfaces\Repositories\Zone\ZoneRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListZonesUseCase
{
    public function __construct(
        private ZoneRepositoryInterface $zones,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListZonesQuery $query): ZoneListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A zone is visible when the user may see its kitchen's region OR that
        // region's shop. `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Zones,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::Zones,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Zones->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->zones
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new ZoneScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->kitchenId),
                fn () => new ZoneKitchenCriteria((string) $query->kitchenId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new ZoneShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new ZoneSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new ZoneIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return ZoneListResponse::fromResult($result);
    }
}
