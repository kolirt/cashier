<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\UpdateCashRegister;

use App\Application\Contexts\Crm\Fiscal\Shared\CashRegisterResponse;
use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Fiscal\Entities\CashRegister\Contexts\CashRegisterCrmContext;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class UpdateCashRegisterUseCase
{
    public function __construct(
        private CashRegisterRepositoryInterface $registers,
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateCashRegisterInput $input): CashRegisterResponse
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

        $shopId = null;

        if (!is_null($input->shopId)) {
            $shopId = ShopId::fromString($input->shopId);

            if (is_null($this->shops->find($shopId))) {
                throw EntityNotFoundException::create('Shop', $input->shopId);
            }
        }

        $register = $this->transaction->execute(function () use ($input, $registerId, $shopId) {
            $register = $this->registers->lockForUpdate()->find($registerId);

            if (is_null($register)) {
                throw EntityNotFoundException::create('CashRegister', $input->id);
            }

            $context = (new CashRegisterCrmContext($register))
                ->rename($input->name)
                ->setProduction($input->isProduction)
                ->setFlags($input->enableCash, $input->enableEmailNotification, $input->enableSmsNotification)
                ->assignShop($shopId)
                ->setActive($input->isActive);

            // Secrets: replace only when a fresh value is supplied.
            if ($input->hasCheckboxConfig && !is_null($input->checkboxConfig)) {
                $context->reconfigureCheckbox($input->checkboxConfig);
            }

            if ($input->hasPrivat24Config) {
                $context->reconfigurePrivat24($input->privat24Config);
            }

            $this->registers->save($register);

            return $register;
        });

        return CashRegisterResponse::fromEntity($register);
    }
}
