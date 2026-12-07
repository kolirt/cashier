<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\UpdateFiscalCondition;

use App\Application\Contexts\Crm\Fiscal\Shared\FiscalConditionResponse;
use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Repositories\FiscalCondition\FiscalConditionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\Fiscal\Entities\FiscalCondition\Contexts\FiscalConditionCrmContext;
use App\Domain\Fiscal\Entities\FiscalCondition\ValueObjects\FiscalConditionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use Illuminate\Validation\ValidationException;

final readonly class UpdateFiscalConditionUseCase
{
    public function __construct(
        private FiscalConditionRepositoryInterface $conditions,
        private CashRegisterRepositoryInterface $registers,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateFiscalConditionInput $input): FiscalConditionResponse
    {
        $conditionId = FiscalConditionId::fromString($input->id);

        $condition = $this->conditions->find($conditionId);

        if (is_null($condition)) {
            throw EntityNotFoundException::create('FiscalCondition', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Fiscal,
            PermissionAction::Update,
            scopeShopId: $condition->getShopId(),
        );

        $cashRegisterId = CashRegisterId::fromString($input->cashRegisterId);

        if (is_null($this->registers->find($cashRegisterId))) {
            throw ValidationException::withMessages([
                'cash_register_id' => __('fiscal.cash_register_not_found'),
            ]);
        }

        if ($this->conditions->existsUnique($condition->getShopId(), $input->paymentType, $input->frontpadStatus, $conditionId)) {
            throw ValidationException::withMessages([
                'frontpad_status' => __('fiscal.condition_duplicate'),
            ]);
        }

        $condition = $this->transaction->execute(function () use ($input, $conditionId, $cashRegisterId) {
            $condition = $this->conditions->lockForUpdate()->find($conditionId);

            if (is_null($condition)) {
                throw EntityNotFoundException::create('FiscalCondition', $input->id);
            }

            (new FiscalConditionCrmContext($condition))->edit(
                paymentType: $input->paymentType,
                frontpadStatus: $input->frontpadStatus,
                onlyIfNeedClient: $input->onlyIfNeedClient,
                cashRegisterId: $cashRegisterId,
            );

            $this->conditions->save($condition);

            return $condition;
        });

        return FiscalConditionResponse::fromEntity($condition);
    }
}
