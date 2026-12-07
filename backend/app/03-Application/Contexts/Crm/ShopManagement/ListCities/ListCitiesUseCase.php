<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ListCities;

use App\Application\Contexts\Crm\ShopManagement\ListCities\Response\CityListResponse;
use App\Application\Interfaces\Repositories\City\CityRepositoryInterface;
use App\Application\Interfaces\Repositories\City\Criteria\CityIsActiveCriteria;
use App\Application\Interfaces\Repositories\City\Criteria\CityRegionCriteria;
use App\Application\Interfaces\Repositories\City\Criteria\CityScopeCriteria;
use App\Application\Interfaces\Repositories\City\Criteria\CitySearchCriteria;
use App\Application\Interfaces\Repositories\City\Criteria\CityShopCriteria;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;

final readonly class ListCitiesUseCase
{
    public function __construct(
        private CityRepositoryInterface $cities,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListCitiesQuery $query): CityListResponse
    {
        $userId = CrmUserId::fromString($query->actingUserId);

        // A city is visible when the user may see its region OR its region's
        // shop. `null` from either helper means unrestricted access.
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

        $result = $this->cities
            ->withWhenCriteria(
                !$unrestricted,
                fn () => new CityScopeCriteria($allowedShops ?? [], $allowedRegions ?? []),
            )
            ->withWhenCriteria(
                !is_null($query->regionId),
                fn () => new CityRegionCriteria((string) $query->regionId),
            )
            ->withWhenCriteria(
                !is_null($query->shopId),
                fn () => new CityShopCriteria((string) $query->shopId),
            )
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new CitySearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new CityIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return CityListResponse::fromResult($result);
    }
}
