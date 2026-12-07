<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Orders\GetOrder;

use App\Application\Contexts\Crm\Orders\Shared\OrderResponse;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetOrderUseCase
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetOrderInput $input): OrderResponse
    {
        $order = $this->orders->find(OrderId::fromString($input->id));

        if (is_null($order)) {
            throw EntityNotFoundException::create('Order', $input->id);
        }

        // Either a shop-scoped grant (on the order's shop) or a region-scoped
        // grant (on the order's region) satisfies the check.
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Orders,
            PermissionAction::View,
            scopeShopId: $order->getShopId(),
            scopeRegionId: $order->getRegionId(),
        );

        return OrderResponse::fromEntity($order);
    }
}
