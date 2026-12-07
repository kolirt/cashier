<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\GetCashRegister;

use App\Application\Contexts\Crm\Fiscal\Shared\CashRegisterResponse;
use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetCashRegisterUseCase
{
    public function __construct(
        private CashRegisterRepositoryInterface $registers,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetCashRegisterInput $input): CashRegisterResponse
    {
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Fiscal,
            PermissionAction::View,
        );

        $register = $this->registers->find(CashRegisterId::fromString($input->id));

        if (is_null($register)) {
            throw EntityNotFoundException::create('CashRegister', $input->id);
        }

        return CashRegisterResponse::fromEntity($register);
    }
}
