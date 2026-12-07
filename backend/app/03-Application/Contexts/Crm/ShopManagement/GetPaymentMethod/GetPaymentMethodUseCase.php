<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetPaymentMethod;

use App\Application\Contexts\Crm\ShopManagement\Shared\PaymentMethodResponse;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetPaymentMethodUseCase
{
    public function __construct(
        private PaymentMethodRepositoryInterface $paymentMethods,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetPaymentMethodInput $input): PaymentMethodResponse
    {
        $paymentMethod = $this->paymentMethods->find(PaymentMethodId::fromString($input->id));

        if (is_null($paymentMethod)) {
            throw EntityNotFoundException::create('PaymentMethod', $input->id);
        }

        $region = $this->regions->find($paymentMethod->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $paymentMethod->getRegionId()->getValueAsString());
        }

        // Either a shop-scoped grant (matched on the region's shop) or a
        // region-scoped grant (matched on the payment method's region)
        // satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::PaymentMethods,
            PermissionAction::View,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        return PaymentMethodResponse::fromEntity($paymentMethod);
    }
}
