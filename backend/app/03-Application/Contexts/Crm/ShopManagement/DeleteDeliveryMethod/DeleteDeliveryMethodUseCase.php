<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeleteDeliveryMethod;

use App\Application\Interfaces\Repositories\DeliveryMethod\DeliveryMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Contexts\DeliveryMethodCrmContext;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\DeliveryMethodId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteDeliveryMethodUseCase
{
    public function __construct(
        private DeliveryMethodRepositoryInterface $deliveryMethods,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteDeliveryMethodInput $input): void
    {
        $deliveryMethodId = DeliveryMethodId::fromString($input->id);

        $deliveryMethod = $this->deliveryMethods->find($deliveryMethodId);

        if (is_null($deliveryMethod)) {
            throw EntityNotFoundException::create('DeliveryMethod', $input->id);
        }

        $region = $this->regions->find($deliveryMethod->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $deliveryMethod->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::DeliveryMethods,
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $deliveryMethod = $this->transaction->execute(function () use ($input, $deliveryMethodId) {
            $deliveryMethod = $this->deliveryMethods->lockForUpdate()->find($deliveryMethodId);

            if (is_null($deliveryMethod)) {
                throw EntityNotFoundException::create('DeliveryMethod', $input->id);
            }

            $this->deliveryMethods->delete($deliveryMethodId);

            return $deliveryMethod;
        });

        (new DeliveryMethodCrmContext($deliveryMethod))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$deliveryMethod]);
    }
}
