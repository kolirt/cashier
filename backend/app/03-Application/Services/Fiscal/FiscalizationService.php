<?php

declare(strict_types=1);

namespace App\Application\Services\Fiscal;

use App\Application\Interfaces\Repositories\FiscalCondition\FiscalConditionRepositoryInterface;
use App\Application\Interfaces\Repositories\OrderReceipt\OrderReceiptRepositoryInterface;
use App\Application\Interfaces\Services\SystemSettingsInterface;
use App\Domain\Fiscal\Entities\OrderReceipt\Enums\ReceiptType;
use App\Domain\Fiscal\Entities\OrderReceipt\OrderReceipt;
use App\Domain\Ordering\Entities\Order\Order;

/**
 * The pure fiscalization logic, kept out of the thin Frontpad callback. Given a
 * freshly-updated order and the incoming Frontpad status, it decides whether a
 * receipt must be created (matching a FiscalCondition, honouring test phones
 * and the only-if-need-client flag), supersedes any unsigned receipt of the
 * order and records a fresh SELL receipt. Signing happens later, off the queue.
 */
final readonly class FiscalizationService
{
    private const DEFAULT_TEST_PHONES = '380000000000,381111111111';

    public function __construct(
        private FiscalConditionRepositoryInterface $conditions,
        private OrderReceiptRepositoryInterface $receipts,
        private SystemSettingsInterface $settings,
    ) {}

    public function fiscalizeFromCallback(Order $order, string $status): ?OrderReceipt
    {
        // Test phones never produce a real receipt (status is still recorded
        // elsewhere).
        if ($this->isTestPhone($order->getCustomer()->phone)) {
            return null;
        }

        $condition = $this->conditions->findMatch(
            $order->getShopId(),
            $order->getPayment()->code,
            $status,
        );

        if (is_null($condition)) {
            return null;
        }

        if ($condition->getOnlyIfNeedClient() && !$order->getNeedReceipt()) {
            return null;
        }

        // Supersede any not-yet-signed receipt so only the latest is signed.
        $this->receipts->cancelUnsignedForOrder($order->getId());

        $receipt = OrderReceipt::create(
            orderId: $order->getId(),
            cashRegisterId: $condition->getCashRegisterId(),
            shopId: $order->getShopId(),
            type: ReceiptType::Sell,
            paymentType: $order->getPayment()->code,
            discount: $order->getTotals()->discount->getValue(),
            total: $order->getTotals()->total->getValue(),
            needReceipt: $order->getNeedReceipt(),
        );

        $this->receipts->save($receipt);

        return $receipt;
    }

    /**
     * Create a RETURN receipt mirroring the order's last signed SELL receipt.
     * Returns null when the order has no signed sell receipt to reverse.
     */
    public function createReturn(Order $order): ?OrderReceipt
    {
        $last = $this->receipts->lastSignedSellForOrder($order->getId());

        if (is_null($last)) {
            return null;
        }

        $receipt = OrderReceipt::create(
            orderId: $order->getId(),
            cashRegisterId: $last->getCashRegisterId(),
            shopId: $last->getShopId(),
            type: ReceiptType::Return,
            paymentType: $last->getPaymentType(),
            discount: $last->getDiscount(),
            total: $last->getTotal(),
            needReceipt: $order->getNeedReceipt(),
        );

        $this->receipts->save($receipt);

        return $receipt;
    }

    private function isTestPhone(?string $phone): bool
    {
        if (is_null($phone)) {
            return false;
        }

        $normalized = preg_replace('/\D+/', '', $phone) ?? '';

        if ($normalized === '') {
            return false;
        }

        $raw = $this->settings->get('checkbox.test_phones', self::DEFAULT_TEST_PHONES) ?? '';

        foreach (explode(',', $raw) as $candidate) {
            $candidate = preg_replace('/\D+/', '', $candidate) ?? '';

            if ($candidate !== '' && $candidate === $normalized) {
                return true;
            }
        }

        return false;
    }
}
