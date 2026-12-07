<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\GetBalanceType;

use App\Application\Contexts\Crm\Loyalty\Shared\BalanceTypeResponse;
use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetBalanceTypeUseCase
{
    public function __construct(
        private BalanceTypeRepositoryInterface $balanceTypes,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetBalanceTypeInput $input): BalanceTypeResponse
    {
        $balanceType = $this->balanceTypes->find(BalanceTypeId::fromString($input->id));

        if (is_null($balanceType)) {
            throw EntityNotFoundException::create('BalanceType', $input->id);
        }

        $region = $this->regions->find($balanceType->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $balanceType->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Loyalty,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return BalanceTypeResponse::fromEntity($balanceType);
    }
}
