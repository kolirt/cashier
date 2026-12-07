<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetKitchen;

use App\Application\Contexts\Crm\ShopManagement\Shared\KitchenResponse;
use App\Application\Interfaces\Repositories\Kitchen\KitchenRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetKitchenUseCase
{
    public function __construct(
        private KitchenRepositoryInterface $kitchens,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetKitchenInput $input): KitchenResponse
    {
        $kitchen = $this->kitchens->find(KitchenId::fromString($input->id));

        if (is_null($kitchen)) {
            throw EntityNotFoundException::create('Kitchen', $input->id);
        }

        $region = $this->regions->find($kitchen->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $kitchen->getRegionId()->getValueAsString());
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the kitchen's region) satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Kitchens,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return KitchenResponse::fromEntity($kitchen);
    }
}
