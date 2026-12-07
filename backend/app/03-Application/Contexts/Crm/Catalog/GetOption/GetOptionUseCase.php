<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\GetOption;

use App\Application\Contexts\Crm\Catalog\Shared\OptionResponse;
use App\Application\Interfaces\Repositories\Option\OptionRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Catalog\Entities\Option\ValueObjects\OptionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetOptionUseCase
{
    public function __construct(
        private OptionRepositoryInterface $options,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetOptionInput $input): OptionResponse
    {
        $option = $this->options->find(OptionId::fromString($input->id));

        if (is_null($option)) {
            throw EntityNotFoundException::create('Option', $input->id);
        }

        $region = $this->regions->find($option->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $option->getRegionId()->getValueAsString());
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the region id) satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return OptionResponse::fromEntity($option);
    }
}
