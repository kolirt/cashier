<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetCity;

use App\Application\Contexts\Crm\ShopManagement\Shared\CityResponse;
use App\Application\Interfaces\Repositories\City\CityRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\ShopManagement\Entities\City\ValueObjects\CityId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetCityUseCase
{
    public function __construct(
        private CityRepositoryInterface $cities,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetCityInput $input): CityResponse
    {
        $city = $this->cities->find(CityId::fromString($input->id));

        if (is_null($city)) {
            throw EntityNotFoundException::create('City', $input->id);
        }

        $region = $this->regions->find($city->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $city->getRegionId()->getValueAsString());
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the city's region) satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Regions,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return CityResponse::fromEntity($city);
    }
}
