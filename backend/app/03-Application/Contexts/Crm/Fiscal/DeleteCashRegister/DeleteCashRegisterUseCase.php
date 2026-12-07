<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\DeleteCashRegister;

use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteCashRegisterUseCase
{
    public function __construct(
        private CashRegisterRepositoryInterface $registers,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteCashRegisterInput $input): void
    {
        $registerId = CashRegisterId::fromString($input->id);

        if (is_null($this->registers->find($registerId))) {
            throw EntityNotFoundException::create('CashRegister', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Fiscal,
            PermissionAction::Delete,
        );

        $this->transaction->execute(function () use ($registerId): void {
            $this->registers->delete($registerId);
        });
    }
}
