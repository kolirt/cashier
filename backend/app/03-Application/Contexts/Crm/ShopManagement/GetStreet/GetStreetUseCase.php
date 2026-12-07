<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetStreet;

use App\Application\Contexts\Crm\ShopManagement\Shared\StreetResponse;
use App\Application\Interfaces\Repositories\City\CityRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Street\StreetRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\ShopManagement\Entities\Street\ValueObjects\StreetId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetStreetUseCase
{
    public function __construct(
        private StreetRepositoryInterface $streets,
        private CityRepositoryInterface $cities,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetStreetInput $input): StreetResponse
    {
        $street = $this->streets->find(StreetId::fromString($input->id));

        if (is_null($street)) {
            throw EntityNotFoundException::create('Street', $input->id);
        }

        $city = $this->cities->find($street->getCityId());

        if (is_null($city)) {
            throw EntityNotFoundException::create('City', $street->getCityId()->getValueAsString());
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

        return StreetResponse::fromEntity($street);
    }
}
