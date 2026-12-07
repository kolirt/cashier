<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeleteKitchen;

use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\Kitchen\Contexts\KitchenCrmContext;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteKitchenUseCase
{
    public function __construct(
        private KitchenRepositoryInterface $kitchens,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteKitchenInput $input): void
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
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $kitchen = $this->transaction->execute(function () use ($input, $kitchenId) {
            $kitchen = $this->kitchens->lockForUpdate()->find($kitchenId);

            if (is_null($kitchen)) {
                throw EntityNotFoundException::create('Kitchen', $input->id);
            }

            $this->kitchens->delete($kitchenId);

            return $kitchen;
        });

        (new KitchenCrmContext($kitchen))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$kitchen]);
    }
}
