<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\ListCashRegisters;

use App\Application\Contexts\Crm\Fiscal\ListCashRegisters\Response\CashRegisterListResponse;
use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Repositories\CashRegister\Criteria\CashRegisterIsActiveCriteria;
use App\Application\Interfaces\Repositories\CashRegister\Criteria\CashRegisterSearchCriteria;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;

final readonly class ListCashRegistersUseCase
{
    public function __construct(
        private CashRegisterRepositoryInterface $registers,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListCashRegistersQuery $query): CashRegisterListResponse
    {
        // Registers are global; a Fiscal-view grant (or admin) is required.
        $this->permissions->ensure(
            CrmUserId::fromString($query->actingUserId),
            PermissionSection::Fiscal,
            PermissionAction::View,
        );

        $result = $this->registers
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new CashRegisterSearchCriteria((string) $query->search),
            )
            ->withWhenCriteria(
                !is_null($query->isActive),
                fn () => new CashRegisterIsActiveCriteria((bool) $query->isActive),
            )
            ->paginate($query->page, $query->perPage);

        return CashRegisterListResponse::fromResult($result);
    }
}
