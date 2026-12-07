<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\DeleteBalanceType;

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

final readonly class DeleteBalanceTypeUseCase
{
    public function __construct(
        private BalanceTypeRepositoryInterface $balanceTypes,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteBalanceTypeInput $input): void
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
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $balanceType = $this->transaction->execute(function () use ($input, $balanceTypeId) {
            $balanceType = $this->balanceTypes->lockForUpdate()->find($balanceTypeId);

            if (is_null($balanceType)) {
                throw EntityNotFoundException::create('BalanceType', $input->id);
            }

            $this->balanceTypes->delete($balanceTypeId);

            return $balanceType;
        });

        (new BalanceTypeCrmContext($balanceType))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$balanceType]);
    }
}
