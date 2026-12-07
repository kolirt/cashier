<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\CreateFiscalCondition;

use App\Application\Contexts\Crm\Fiscal\Shared\FiscalConditionResponse;
use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Repositories\FiscalCondition\FiscalConditionRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\Fiscal\Entities\FiscalCondition\Contexts\FiscalConditionCrmContext;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use Illuminate\Validation\ValidationException;

final readonly class CreateFiscalConditionUseCase
{
    public function __construct(
        private FiscalConditionRepositoryInterface $conditions,
        private CashRegisterRepositoryInterface $registers,
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateFiscalConditionInput $input): FiscalConditionResponse
    {
        $shopId = ShopId::fromString($input->shopId);

        if (is_null($this->shops->find($shopId))) {
            throw EntityNotFoundException::create('Shop', $input->shopId);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Fiscal,
            PermissionAction::Create,
            scopeShopId: $shopId,
        );

        $cashRegisterId = CashRegisterId::fromString($input->cashRegisterId);

        if (is_null($this->registers->find($cashRegisterId))) {
            throw ValidationException::withMessages([
                'cash_register_id' => __('fiscal.cash_register_not_found'),
            ]);
        }

        if ($this->conditions->existsUnique($shopId, $input->paymentType, $input->frontpadStatus)) {
            throw ValidationException::withMessages([
                'frontpad_status' => __('fiscal.condition_duplicate'),
            ]);
        }

        $condition = $this->transaction->execute(function () use ($input, $shopId, $cashRegisterId) {
            $condition = FiscalConditionCrmContext::create(
                shopId: $shopId,
                paymentType: $input->paymentType,
                frontpadStatus: $input->frontpadStatus,
                onlyIfNeedClient: $input->onlyIfNeedClient,
                cashRegisterId: $cashRegisterId,
            )->getCondition();

            $this->conditions->save($condition);

            return $condition;
        });

        return FiscalConditionResponse::fromEntity($condition);
    }
}
