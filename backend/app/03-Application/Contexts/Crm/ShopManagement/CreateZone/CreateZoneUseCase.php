<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreateZone;

use App\Application\Contexts\Crm\ShopManagement\Shared\ZoneResponse;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Zone\ZoneRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Zone\Contexts\ZoneCrmContext;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneColor;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneName;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZonePaths;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class CreateZoneUseCase
{
    public function __construct(
        private ZoneRepositoryInterface $zones,
        private KitchenRepositoryInterface $kitchens,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateZoneInput $input): ZoneResponse
    {
        $kitchenId = KitchenId::fromString($input->kitchenId);

        $kitchen = $this->kitchens->find($kitchenId);

        if (is_null($kitchen)) {
            throw EntityNotFoundException::create('Kitchen', $input->kitchenId);
        }

        $region = $this->regions->find($kitchen->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $kitchen->getRegionId()->getValueAsString());
        }

        // A zone is created under a kitchen, so the grant is checked through
        // the kitchen's region: its shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Zones,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $zone = $this->transaction->execute(function () use ($input, $kitchenId) {
            $zone = ZoneCrmContext::create(
                kitchenId: $kitchenId,
                name: ZoneName::fromString($input->name),
                color: ZoneColor::fromOptionalString($input->color),
                paths: ZonePaths::fromArray($input->paths),
                deliveryPrice: Cents::fromInt($input->deliveryPrice),
                minOrderAmount: Cents::fromInt($input->minOrderAmount),
                freeDeliveryFrom: Cents::optionalFromInt($input->freeDeliveryFrom),
                isActive: IsActive::fromBool($input->isActive),
            )->getZone();

            $this->zones->save($zone);

            return $zone;
        });

        $this->eventDispatcher->dispatchAll([$zone]);

        return ZoneResponse::fromEntity($zone);
    }
}
