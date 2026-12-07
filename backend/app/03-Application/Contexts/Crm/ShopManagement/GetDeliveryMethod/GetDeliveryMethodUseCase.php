<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetDeliveryMethod;

use App\Application\Contexts\Crm\ShopManagement\Shared\DeliveryMethodResponse;
use App\Application\Interfaces\Repositories\DeliveryMethod\DeliveryMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\DeliveryMethodId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetDeliveryMethodUseCase
{
    public function __construct(
        private DeliveryMethodRepositoryInterface $deliveryMethods,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetDeliveryMethodInput $input): DeliveryMethodResponse
    {
        $deliveryMethod = $this->deliveryMethods->find(DeliveryMethodId::fromString($input->id));

        if (is_null($deliveryMethod)) {
            throw EntityNotFoundException::create('DeliveryMethod', $input->id);
        }

        $region = $this->regions->find($deliveryMethod->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $deliveryMethod->getRegionId()->getValueAsString());
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the delivery method's region)
        // satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::DeliveryMethods,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return DeliveryMethodResponse::fromEntity($deliveryMethod);
    }
}
