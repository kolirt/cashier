<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\DeleteFiscalCondition;

use App\Application\Interfaces\Repositories\FiscalCondition\FiscalConditionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Fiscal\Entities\FiscalCondition\ValueObjects\FiscalConditionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteFiscalConditionUseCase
{
    public function __construct(
        private FiscalConditionRepositoryInterface $conditions,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteFiscalConditionInput $input): void
    {
        $conditionId = FiscalConditionId::fromString($input->id);

        $condition = $this->conditions->find($conditionId);

        if (is_null($condition)) {
            throw EntityNotFoundException::create('FiscalCondition', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Fiscal,
            PermissionAction::Delete,
            scopeShopId: $condition->getShopId(),
        );

        $this->transaction->execute(function () use ($conditionId): void {
            $this->conditions->delete($conditionId);
        });
    }
}
