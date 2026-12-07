<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ToggleKitchenActive;

use App\Application\Contexts\Crm\ShopManagement\Shared\KitchenResponse;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Kitchen\Contexts\KitchenCrmContext;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class ToggleKitchenActiveUseCase
{
    public function __construct(
        private KitchenRepositoryInterface $kitchens,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(ToggleKitchenActiveInput $input): KitchenResponse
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

        $kitchen = $this->transaction->execute(function () use ($input, $kitchenId) {
            $kitchen = $this->kitchens->lockForUpdate()->find($kitchenId);

            if (is_null($kitchen)) {
                throw EntityNotFoundException::create('Kitchen', $input->id);
            }

            (new KitchenCrmContext($kitchen))
                ->setActive(IsActive::fromBool(!$kitchen->getIsActive()->getValue()))
                ->recordUpdated();

            $this->kitchens->save($kitchen);

            return $kitchen;
        });

        $this->eventDispatcher->dispatchAll([$kitchen]);

        return KitchenResponse::fromEntity($kitchen);
    }
}
