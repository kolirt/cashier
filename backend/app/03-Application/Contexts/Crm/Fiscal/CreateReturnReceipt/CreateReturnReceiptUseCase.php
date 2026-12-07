<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\CreateReturnReceipt;

use App\Application\Contexts\Crm\Fiscal\Shared\OrderReceiptResponse;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Application\Services\Fiscal\FiscalizationService;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use Illuminate\Validation\ValidationException;

/**
 * Issues a RETURN receipt reversing an order's last signed SELL receipt. The
 * receipt is created unsigned and signed by the same checkbox:sign-receipts
 * pipeline (with goods[].is_return = true).
 */
final readonly class CreateReturnReceiptUseCase
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private FiscalizationService $fiscalization,
        private PermissionCheckerInterface $permissions,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateReturnReceiptInput $input): OrderReceiptResponse
    {
        $order = $this->orders->find(OrderId::fromString($input->orderId));

        if (is_null($order)) {
            throw EntityNotFoundException::create('Order', $input->orderId);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Fiscal,
            PermissionAction::Update,
            scopeShopId: $order->getShopId(),
        );

        $receipt = $this->transaction->execute(function () use ($order) {
            return $this->fiscalization->createReturn($order);
        });

        if (is_null($receipt)) {
            throw ValidationException::withMessages([
                'order' => __('fiscal.no_signed_receipt'),
            ]);
        }

        return OrderReceiptResponse::fromEntity($receipt);
    }
}
