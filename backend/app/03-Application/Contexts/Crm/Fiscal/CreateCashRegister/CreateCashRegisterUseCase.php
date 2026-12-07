<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\CreateCashRegister;

use App\Application\Contexts\Crm\Fiscal\Shared\CashRegisterResponse;
use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Fiscal\Entities\CashRegister\Contexts\CashRegisterCrmContext;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class CreateCashRegisterUseCase
{
    public function __construct(
        private CashRegisterRepositoryInterface $registers,
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateCashRegisterInput $input): CashRegisterResponse
    {
        // Registers are global — the Fiscal section is not shop-scoped.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Fiscal,
            PermissionAction::Create,
        );

        $shopId = null;

        if (!is_null($input->shopId)) {
            $shopId = ShopId::fromString($input->shopId);

            if (is_null($this->shops->find($shopId))) {
                throw EntityNotFoundException::create('Shop', $input->shopId);
            }
        }

        $register = $this->transaction->execute(function () use ($input, $shopId) {
            $register = CashRegisterCrmContext::create(
                name: $input->name,
                checkboxConfig: $input->checkboxConfig,
                isProduction: $input->isProduction,
                enableCash: $input->enableCash,
                enableEmailNotification: $input->enableEmailNotification,
                enableSmsNotification: $input->enableSmsNotification,
                privat24Config: $input->privat24Config,
                shopId: $shopId,
                isActive: $input->isActive,
            )->getCashRegister();

            $this->registers->save($register);

            return $register;
        });

        return CashRegisterResponse::fromEntity($register);
    }
}
