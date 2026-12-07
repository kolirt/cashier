<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\ToggleCashRegisterActive;

use App\Application\Contexts\Crm\Fiscal\Shared\CashRegisterResponse;
use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Fiscal\Entities\CashRegister\Contexts\CashRegisterCrmContext;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class ToggleCashRegisterActiveUseCase
{
    public function __construct(
        private CashRegisterRepositoryInterface $registers,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(ToggleCashRegisterActiveInput $input): CashRegisterResponse
    {
        $registerId = CashRegisterId::fromString($input->id);

        if (is_null($this->registers->find($registerId))) {
            throw EntityNotFoundException::create('CashRegister', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Fiscal,
            PermissionAction::Update,
        );

        $register = $this->transaction->execute(function () use ($input, $registerId) {
            $register = $this->registers->lockForUpdate()->find($registerId);

            if (is_null($register)) {
                throw EntityNotFoundException::create('CashRegister', $input->id);
            }

            (new CashRegisterCrmContext($register))->toggleActive();

            $this->registers->save($register);

            return $register;
        });

        return CashRegisterResponse::fromEntity($register);
    }
}
