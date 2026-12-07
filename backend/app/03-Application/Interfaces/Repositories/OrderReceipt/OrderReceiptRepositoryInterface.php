<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\OrderReceipt;

use App\Domain\Fiscal\Entities\OrderReceipt\OrderReceipt;
use App\Domain\Fiscal\Entities\OrderReceipt\ValueObjects\OrderReceiptId;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;

interface OrderReceiptRepositoryInterface
{
    public function find(OrderReceiptId $id): ?OrderReceipt;

    public function findByReceiptUid(string $receiptUid): ?OrderReceipt;

    /** @return list<OrderReceipt> */
    public function forOrder(OrderId $orderId): array;

    /**
     * Receipts awaiting a signature: not sending, no receipt uid yet, not
     * canceled.
     *
     * @return list<OrderReceipt>
     */
    public function pendingUnsigned(): array;

    /**
     * Cancel every not-yet-signed receipt of an order (used before creating a
     * fresh receipt so a superseded one is never signed).
     */
    public function cancelUnsignedForOrder(OrderId $orderId): void;

    public function hasSignedForOrder(OrderId $orderId): bool;

    public function lastSignedSellForOrder(OrderId $orderId): ?OrderReceipt;

    public function save(OrderReceipt $receipt): void;
}
