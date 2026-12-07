<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreateDeliveryMethod;

use App\Application\Contexts\Crm\ShopManagement\Shared\DeliveryMethodResponse;
use App\Application\Interfaces\Repositories\DeliveryMethod\DeliveryMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Contexts\DeliveryMethodCrmContext;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Enums\DeliveryMethodType;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class CreateDeliveryMethodUseCase
{
    public function __construct(
        private DeliveryMethodRepositoryInterface $deliveryMethods,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateDeliveryMethodInput $input): DeliveryMethodResponse
    {
        $regionId = RegionId::fromString($input->regionId);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->regionId);
        }

        // A delivery method is created under a region, so the grant is checked
        // by the region's shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::DeliveryMethods,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $deliveryMethod = $this->transaction->execute(function () use ($input, $regionId) {
            $deliveryMethod = DeliveryMethodCrmContext::create(
                regionId: $regionId,
                name: TranslatableString::fromArray($input->name),
                type: DeliveryMethodType::from($input->type),
                isActive: IsActive::fromBool($input->isActive),
                sortOrder: SortOrder::fromInt($input->sortOrder),
            )->getDeliveryMethod();

            $this->deliveryMethods->save($deliveryMethod);

            return $deliveryMethod;
        });

        $this->eventDispatcher->dispatchAll([$deliveryMethod]);

        return DeliveryMethodResponse::fromEntity($deliveryMethod);
    }
}
