<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListRegions;

use App\Application\Contexts\Crm\ShopManagement\ListRegions\Response\RegionListResponse;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionIsActiveCriteria;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionScopeCriteria;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionSearchCriteria;
use App\Application\Interfaces\Repositories\Region\Criteria\RegionShopCriteria;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListRegionsUseCase
{
    public function __construct(
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListRegionsQuery $query): RegionListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A region is visible when the user may see its shop OR the region
        // itself. `null` from either helper means unrestricted access.
        $allowedShops = $this->permissions->allowedShopIds(
            $userId,
            PermissionSection::Regions,
            PermissionAction::View,
        );
        $allowedRegions = $this->permissions->allowedRegionIds(
            $userId,
            PermissionSection::Regions,
            PermissionAction::View,
        );

        $unrestricted = is_null($allowedShops) || is_null($allowedRegions);

        if (!$unrestricted && $allowedShops === [] && $allowedRegions === []) {
            throw PermissionDeniedException::forSection(
                PermissionSection::Regions->getValue(),
                PermissionAction::View->getValue(),
            );
        }

        $result = $this->regions
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new RegionScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new RegionShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new RegionSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new RegionIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return RegionListResponse::fromResult($result);
    }
}
