<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetRegion;

use App\Application\Contexts\Crm\ShopManagement\Shared\RegionResponse;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetRegionUseCase
{
    public function __construct(
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetRegionInput $input): RegionResponse
    {
        $region = $this->regions->find(RegionId::fromString($input->id));

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->id);
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the region id) satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Regions,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return RegionResponse::fromEntity($region);
    }
}
