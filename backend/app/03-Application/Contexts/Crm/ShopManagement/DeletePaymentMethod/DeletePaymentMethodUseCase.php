<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeletePaymentMethod;

use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\PaymentMethod\Contexts\PaymentMethodCrmContext;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeletePaymentMethodUseCase
{
    public function __construct(
        private PaymentMethodRepositoryInterface $paymentMethods,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeletePaymentMethodInput $input): void
    {
        $paymentMethodId = PaymentMethodId::fromString($input->id);

        $paymentMethod = $this->paymentMethods->find($paymentMethodId);

        if (is_null($paymentMethod)) {
            throw EntityNotFoundException::create('PaymentMethod', $input->id);
        }

        $region = $this->regions->find($paymentMethod->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $paymentMethod->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::PaymentMethods,
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $paymentMethod = $this->transaction->execute(function () use ($input, $paymentMethodId) {
            $paymentMethod = $this->paymentMethods->lockForUpdate()->find($paymentMethodId);

            if (is_null($paymentMethod)) {
                throw EntityNotFoundException::create('PaymentMethod', $input->id);
            }

            $this->paymentMethods->delete($paymentMethodId);

            return $paymentMethod;
        });

        (new PaymentMethodCrmContext($paymentMethod))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$paymentMethod]);
    }
}
