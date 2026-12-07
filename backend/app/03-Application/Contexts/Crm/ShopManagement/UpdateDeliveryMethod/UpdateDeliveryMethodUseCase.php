<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\UpdateDeliveryMethod;

use App\Application\Contexts\Crm\ShopManagement\Shared\DeliveryMethodResponse;
use App\Application\Interfaces\Repositories\DeliveryMethod\DeliveryMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Contexts\DeliveryMethodCrmContext;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Enums\DeliveryMethodType;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\DeliveryMethodId;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\SortOrder;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class UpdateDeliveryMethodUseCase
{
    public function __construct(
        private DeliveryMethodRepositoryInterface $deliveryMethods,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateDeliveryMethodInput $input): DeliveryMethodResponse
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
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $deliveryMethod = $this->transaction->execute(function () use ($input, $deliveryMethodId) {
            $deliveryMethod = $this->deliveryMethods->lockForUpdate()->find($deliveryMethodId);

            if (is_null($deliveryMethod)) {
                throw EntityNotFoundException::create('DeliveryMethod', $input->id);
            }

            (new DeliveryMethodCrmContext($deliveryMethod))
                ->rename(TranslatableString::fromArray($input->name))
                ->retype(DeliveryMethodType::from($input->type))
                ->reorder(SortOrder::fromInt($input->sortOrder))
                ->recordUpdated();

            $this->deliveryMethods->save($deliveryMethod);

            return $deliveryMethod;
        });

        $this->eventDispatcher->dispatchAll([$deliveryMethod]);

        return DeliveryMethodResponse::fromEntity($deliveryMethod);
    }
}
