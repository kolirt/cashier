<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\UpdateZone;

use App\Application\Contexts\Crm\ShopManagement\Shared\ZoneResponse;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Repositories\Zone\ZoneRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Zone\Contexts\ZoneCrmContext;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneColor;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneId;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneName;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZonePaths;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class UpdateZoneUseCase
{
    public function __construct(
        private ZoneRepositoryInterface $zones,
        private KitchenRepositoryInterface $kitchens,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateZoneInput $input): ZoneResponse
    {
        $zoneId = ZoneId::fromString($input->id);

        $zone = $this->zones->find($zoneId);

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

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Zones,
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $zone = $this->transaction->execute(function () use ($input, $zoneId) {
            $zone = $this->zones->lockForUpdate()->find($zoneId);

            if (is_null($zone)) {
                throw EntityNotFoundException::create('Zone', $input->id);
            }

            (new ZoneCrmContext($zone))
                ->rename(ZoneName::fromString($input->name))
                ->recolor(ZoneColor::fromOptionalString($input->color))
                ->redraw(ZonePaths::fromArray($input->paths))
                ->reprice(
                    deliveryPrice: Cents::fromInt($input->deliveryPrice),
                    minOrderAmount: Cents::fromInt($input->minOrderAmount),
                    freeDeliveryFrom: Cents::optionalFromInt($input->freeDeliveryFrom),
                )
                ->recordUpdated();

            $this->zones->save($zone);

            return $zone;
        });

        $this->eventDispatcher->dispatchAll([$zone]);

        return ZoneResponse::fromEntity($zone);
    }
}
