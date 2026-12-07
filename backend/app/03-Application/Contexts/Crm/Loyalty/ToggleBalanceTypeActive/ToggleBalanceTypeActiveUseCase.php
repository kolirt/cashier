<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\ToggleBalanceTypeActive;

use App\Application\Contexts\Crm\Loyalty\Shared\BalanceTypeResponse;
use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Loyalty\Entities\BalanceType\Contexts\BalanceTypeCrmContext;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class ToggleBalanceTypeActiveUseCase
{
    public function __construct(
        private BalanceTypeRepositoryInterface $balanceTypes,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(ToggleBalanceTypeActiveInput $input): BalanceTypeResponse
    {
        $balanceTypeId = BalanceTypeId::fromString($input->id);

        $balanceType = $this->balanceTypes->find($balanceTypeId);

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
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $balanceType = $this->transaction->execute(function () use ($input, $balanceTypeId) {
            $balanceType = $this->balanceTypes->lockForUpdate()->find($balanceTypeId);

            if (is_null($balanceType)) {
                throw EntityNotFoundException::create('BalanceType', $input->id);
            }

            (new BalanceTypeCrmContext($balanceType))
                ->toggleActive()
                ->recordUpdated();

            $this->balanceTypes->save($balanceType);

            return $balanceType;
        });

        $this->eventDispatcher->dispatchAll([$balanceType]);

        return BalanceTypeResponse::fromEntity($balanceType);
    }
}
