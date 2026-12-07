<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetZone;

use App\Application\Contexts\Crm\ShopManagement\Shared\ZoneResponse;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Zone\ZoneRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetZoneUseCase
{
    public function __construct(
        private ZoneRepositoryInterface $zones,
        private KitchenRepositoryInterface $kitchens,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetZoneInput $input): ZoneResponse
    {
        $zone = $this->zones->find(ZoneId::fromString($input->id));

        if (is_null($zone)) {
            throw EntityNotFoundException::create('Zone', $input->id);
        }

        $kitchen = $this->kitchens->find($zone->getKitchenId());

        if (is_null($kitchen)) {
            throw EntityNotFoundException::create('Kitchen', $zone->getKitchenId()->getValueAsString());
        }

        $region = $this->regions->find($kitchen->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $kitchen->getRegionId()->getValueAsString());
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the kitchen's region) satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Zones,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return ZoneResponse::fromEntity($zone);
    }
}
