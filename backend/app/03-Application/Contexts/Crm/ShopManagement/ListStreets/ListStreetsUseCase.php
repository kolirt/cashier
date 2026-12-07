<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListStreets;

use App\Application\Contexts\Crm\ShopManagement\ListStreets\Response\StreetListResponse;
use App\Application\Interfaces\Repositories\Street\Criteria\StreetCityCriteria;
use App\Application\Interfaces\Repositories\Street\Criteria\StreetIsActiveCriteria;
use App\Application\Interfaces\Repositories\Street\Criteria\StreetScopeCriteria;
use App\Application\Interfaces\Repositories\Street\Criteria\StreetSearchCriteria;
use App\Application\Interfaces\Repositories\Street\Criteria\StreetShopCriteria;
use App\Application\Interfaces\Repositories\Street\StreetRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListStreetsUseCase
{
    public function __construct(
        private StreetRepositoryInterface $streets,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListStreetsQuery $query): StreetListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A street is visible when the user may see its city's region OR that
        // region's shop. `null` from either helper means unrestricted access.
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

        $result = $this->streets
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new StreetScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->cityId),
                fn () => new StreetCityCriteria((string) $query->cityId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new StreetShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new StreetSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new StreetIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return StreetListResponse::fromResult($result);
    }
}
