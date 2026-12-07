<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\ListOrderReceipts;

use App\Application\Contexts\Crm\Fiscal\Shared\OrderReceiptResponse;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\OrderReceipt\OrderReceiptRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Fiscal\Entities\OrderReceipt\OrderReceipt;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class ListOrderReceiptsUseCase
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private OrderReceiptRepositoryInterface $receipts,
        private PermissionCheckerInterface $permissions,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function execute(ListOrderReceiptsInput $input): array
    {
        $order = $this->orders->find(OrderId::fromString($input->orderId));

        if (is_null($order)) {
            throw EntityNotFoundException::create('Order', $input->orderId);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Fiscal,
            PermissionAction::View,
            scopeShopId: $order->getShopId(),
        );

        return array_map(
            fn (OrderReceipt $receipt) => OrderReceiptResponse::fromEntity($receipt)->toArray(),
            $this->receipts->forOrder($order->getId()),
        );
    }
}
