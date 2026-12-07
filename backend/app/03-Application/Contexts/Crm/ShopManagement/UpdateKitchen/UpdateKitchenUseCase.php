<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\UpdateKitchen;

use App\Application\Contexts\Crm\ShopManagement\Shared\KitchenResponse;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Kitchen\Contexts\KitchenCrmContext;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\Address;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\Coordinates;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\FrontpadId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\GlovoStoreId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenName;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class UpdateKitchenUseCase
{
    public function __construct(
        private KitchenRepositoryInterface $kitchens,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateKitchenInput $input): KitchenResponse
    {
        $kitchenId = KitchenId::fromString($input->id);

        $kitchen = $this->kitchens->find($kitchenId);

        if (is_null($kitchen)) {
            throw EntityNotFoundException::create('Kitchen', $input->id);
        }

        $region = $this->regions->find($kitchen->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $kitchen->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Kitchens,
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $coordinates = !is_null($input->lat) && !is_null($input->lon)
            ? Coordinates::fromFloats($input->lat, $input->lon)
            : null;

        $kitchen = $this->transaction->execute(function () use ($input, $kitchenId, $coordinates) {
            $kitchen = $this->kitchens->lockForUpdate()->find($kitchenId);

            if (is_null($kitchen)) {
                throw EntityNotFoundException::create('Kitchen', $input->id);
            }

            (new KitchenCrmContext($kitchen))
                ->rename(KitchenName::fromString($input->name))
                ->setFrontpad(
                    FrontpadId::optionalFromInt($input->frontpadAffiliate),
                    FrontpadId::optionalFromInt($input->frontpadPoint),
                )
                ->setGlovoStore(GlovoStoreId::fromOptionalString($input->glovoStoreId))
                ->setAddress(Address::fromOptionalString($input->address))
                ->setCoordinates($coordinates)
                ->recordUpdated();

            $this->kitchens->save($kitchen);

            return $kitchen;
        });

        $this->eventDispatcher->dispatchAll([$kitchen]);

        return KitchenResponse::fromEntity($kitchen);
    }
}
