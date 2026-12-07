<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\UpdateBalanceType;

use App\Application\Contexts\Crm\Loyalty\Shared\BalanceTypeResponse;
use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Loyalty\Entities\BalanceType\Contexts\BalanceTypeCrmContext;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeCode;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\OrderRewardPercent;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\WithdrawRate;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;
use Illuminate\Validation\ValidationException;

final readonly class UpdateBalanceTypeUseCase
{
    public function __construct(
        private BalanceTypeRepositoryInterface $balanceTypes,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateBalanceTypeInput $input): BalanceTypeResponse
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

        $code = null;

        if ($input->hasCode) {
            $code = BalanceTypeCode::fromString((string) $input->code);

            if ($this->balanceTypes->existsByCode($balanceType->getRegionId(), $code, $balanceTypeId)) {
                throw ValidationException::withMessages(['code' => __('loyalty.code_taken')]);
            }
        }

        $balanceType = $this->transaction->execute(function () use ($input, $balanceTypeId, $code) {
            $balanceType = $this->balanceTypes->lockForUpdate()->find($balanceTypeId);

            if (is_null($balanceType)) {
                throw EntityNotFoundException::create('BalanceType', $input->id);
            }

            $context = new BalanceTypeCrmContext($balanceType);

            if ($input->hasName) {
                $context->rename(TranslatableString::fromArray($input->name ?? []));
            }

            if (!is_null($code)) {
                $context->recode($code);
            }

            if ($input->hasOrderRewardPercent) {
                $context->changeReward(OrderRewardPercent::fromInt((int) $input->orderRewardPercent));
            }

            if ($input->hasWithdrawRate) {
                $context->changeWithdrawRate(WithdrawRate::fromInt((int) $input->withdrawRate));
            }

            $context->recordUpdated();

            $this->balanceTypes->save($balanceType);

            return $balanceType;
        });

        $this->eventDispatcher->dispatchAll([$balanceType]);

        return BalanceTypeResponse::fromEntity($balanceType);
    }
}
