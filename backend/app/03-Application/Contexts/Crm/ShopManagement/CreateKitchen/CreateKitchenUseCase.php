<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreateKitchen;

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
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenName;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class CreateKitchenUseCase
{
    public function __construct(
        private KitchenRepositoryInterface $kitchens,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateKitchenInput $input): KitchenResponse
    {
        $regionId = RegionId::fromString($input->regionId);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->regionId);
        }

        // A kitchen is created under a region, so the grant is checked by the
        // region's shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Kitchens,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $coordinates = !is_null($input->lat) && !is_null($input->lon)
            ? Coordinates::fromFloats($input->lat, $input->lon)
            : null;

        $kitchen = $this->transaction->execute(function () use ($input, $regionId, $coordinates) {
            $kitchen = KitchenCrmContext::create(
                regionId: $regionId,
                name: KitchenName::fromString($input->name),
                frontpadAffiliate: FrontpadId::optionalFromInt($input->frontpadAffiliate),
                frontpadPoint: FrontpadId::optionalFromInt($input->frontpadPoint),
                glovoStoreId: GlovoStoreId::fromOptionalString($input->glovoStoreId),
                address: Address::fromOptionalString($input->address),
                coordinates: $coordinates,
                isActive: IsActive::fromBool($input->isActive),
            )->getKitchen();

            $this->kitchens->save($kitchen);

            return $kitchen;
        });

        $this->eventDispatcher->dispatchAll([$kitchen]);

        return KitchenResponse::fromEntity($kitchen);
    }
}
