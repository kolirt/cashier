<?php

declare(strict_types=1);

namespace App\Application\Contexts\Callback\Frontpad;

use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Application\Services\Fiscal\FiscalizationService;
use App\Domain\Ordering\Entities\Order\Order;

/**
 * Handles the Frontpad status callback: match the order by its Frontpad id and
 * record the raw status code (`last_frontpad_code`). Status codes are arbitrary
 * integers the admin maps later, so no OrderStatus semantics are hard-coded
 * here. An unknown order id is a no-op (Frontpad only needs a 200 back). The
 * broadcast to the operators' board is left to the caller.
 */
final readonly class HandleFrontpadCallbackUseCase
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private TransactionInterface $transaction,
        private FiscalizationService $fiscalization,
    ) {}

    public function execute(string $frontpadId, string $status): ?Order
    {
        if ($frontpadId === '' || $status === '') {
            return null;
        }

        $order = $this->orders->findByFrontpadId($frontpadId);

        if (is_null($order)) {
            return null;
        }

        $this->transaction->execute(function () use ($order, $status): void {
            $order->applyFrontpadStatus($status);
            $this->orders->save($order);

            // Fiscalization is condition-driven: create a receipt row when a
            // FiscalCondition matches this shop + payment + status. Signing is
            // deferred to the checkbox:sign-receipts pipeline.
            $this->fiscalization->fiscalizeFromCallback($order, $status);
        });

        return $order;
    }
}
