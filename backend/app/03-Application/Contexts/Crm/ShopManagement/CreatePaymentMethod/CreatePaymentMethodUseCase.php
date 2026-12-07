<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreatePaymentMethod;

use App\Application\Contexts\Crm\ShopManagement\Shared\PaymentMethodResponse;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\PaymentMethod\Contexts\PaymentMethodCrmContext;
use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\CheckboxPaymentType;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\WayforpayConfig;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;

final readonly class CreatePaymentMethodUseCase
{
    public function __construct(
        private PaymentMethodRepositoryInterface $paymentMethods,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreatePaymentMethodInput $input): PaymentMethodResponse
    {
        $regionId = RegionId::fromString($input->regionId);

        $region = $this->regions->find($regionId);

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $input->regionId);
        }

        // A payment method is created under a region, so the grant is checked
        // by the region's shop scope OR the region scope itself.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::PaymentMethods,
            PermissionAction::Create,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $paymentMethod = $this->transaction->execute(function () use ($input, $regionId) {
            $paymentMethod = PaymentMethodCrmContext::create(
                regionId: $regionId,
                name: TranslatableString::fromArray($input->name),
                type: PaymentMethodType::from($input->type),
                checkboxPaymentType: CheckboxPaymentType::fromString($input->checkboxPaymentType),
                wayforpayConfig: is_null($input->wayforpayConfig) ? null : WayforpayConfig::fromArray($input->wayforpayConfig),
                isActive: IsActive::fromBool($input->isActive),
                sortOrder: SortOrder::fromInt($input->sortOrder),
            )->getPaymentMethod();

            $this->paymentMethods->save($paymentMethod);

            return $paymentMethod;
        });

        $this->eventDispatcher->dispatchAll([$paymentMethod]);

        return PaymentMethodResponse::fromEntity($paymentMethod);
    }
}
