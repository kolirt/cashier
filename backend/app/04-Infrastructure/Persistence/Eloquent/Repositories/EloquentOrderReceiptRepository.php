<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\OrderReceipt\OrderReceiptRepositoryInterface;
use App\Domain\Fiscal\Entities\OrderReceipt\Enums\ReceiptType;
use App\Domain\Fiscal\Entities\OrderReceipt\OrderReceipt;
use App\Domain\Fiscal\Entities\OrderReceipt\ValueObjects\OrderReceiptId;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\OrderReceiptModel;

final class EloquentOrderReceiptRepository extends EloquentRepository implements OrderReceiptRepositoryInterface
{
    public function find(OrderReceiptId $id): ?OrderReceipt
    {
        /** @var OrderReceiptModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function findByReceiptUid(string $receiptUid): ?OrderReceipt
    {
        /** @var OrderReceiptModel|null $model */
        $model = OrderReceiptModel::query()
            ->where('receipt_uid', $receiptUid)
            ->first();

        return $model?->toEntity();
    }

    public function forOrder(OrderId $orderId): array
    {
        return OrderReceiptModel::query()
            ->where('order_id', $orderId->getValueAsBinary())
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (OrderReceiptModel $model) => $model->toEntity())
            ->all();
    }

    public function pendingUnsigned(): array
    {
        return OrderReceiptModel::query()
            ->where('sending', false)
            ->whereNull('receipt_uid')
            ->where('canceled', false)
            ->orderBy('created_at')
            ->get()
            ->map(fn (OrderReceiptModel $model) => $model->toEntity())
            ->all();
    }

    public function cancelUnsignedForOrder(OrderId $orderId): void
    {
        OrderReceiptModel::query()
            ->where('order_id', $orderId->getValueAsBinary())
            ->whereNull('receipt_uid')
            ->where('canceled', false)
            ->update(['canceled' => true]);
    }

    public function hasSignedForOrder(OrderId $orderId): bool
    {
        return OrderReceiptModel::query()
            ->where('order_id', $orderId->getValueAsBinary())
            ->whereNotNull('receipt_uid')
            ->exists();
    }

    public function lastSignedSellForOrder(OrderId $orderId): ?OrderReceipt
    {
        /** @var OrderReceiptModel|null $model */
        $model = OrderReceiptModel::query()
            ->where('order_id', $orderId->getValueAsBinary())
            ->where('type', ReceiptType::Sell->getValue())
            ->whereNotNull('receipt_uid')
            ->orderByDesc('receipt_created_at')
            ->first();

        return $model?->toEntity();
    }

    public function save(OrderReceipt $receipt): void
    {
        if ($receipt->isCreated()) {
            OrderReceiptModel::query()->create([
                'id' => $receipt->getId()->getValueAsBinary(),
                'order_id' => $receipt->getOrderId()->getValueAsBinary(),
                'cash_register_id' => $receipt->getCashRegisterId()->getValueAsBinary(),
                'shop_id' => $receipt->getShopId()->getValueAsBinary(),
                'type' => $receipt->getType(),
                'payment_type' => $receipt->getPaymentType(),
                'discount' => $receipt->getDiscount(),
                'total' => $receipt->getTotal(),
                'receipt_uid' => $receipt->getReceiptUid(),
                'receipt_created_at' => $receipt->getReceiptCreatedAt(),
                'sending' => $receipt->isSending(),
                'sending_at' => $receipt->getSendingAt(),
                'canceled' => $receipt->isCanceled(),
                'need_receipt' => $receipt->getNeedReceipt(),
                'receipt_sent_via_email_at' => $receipt->getReceiptSentViaEmailAt(),
                'receipt_sent_via_sms_at' => $receipt->getReceiptSentViaSmsAt(),
                'sms_uuid' => $receipt->getSmsUuid(),
            ]);
        } elseif ($receipt->isDirty()) {
            OrderReceiptModel::query()
                ->where('id', $receipt->getId()->getValueAsBinary())
                ->update($this->onlyDirty($receipt, [
                    'receiptUid' => ['receipt_uid' => $receipt->getReceiptUid()],
                    'receiptCreatedAt' => ['receipt_created_at' => $receipt->getReceiptCreatedAt()],
                    'sending' => ['sending' => $receipt->isSending()],
                    'sendingAt' => ['sending_at' => $receipt->getSendingAt()],
                    'canceled' => ['canceled' => $receipt->isCanceled()],
                    'receiptSentViaEmailAt' => ['receipt_sent_via_email_at' => $receipt->getReceiptSentViaEmailAt()],
                    'receiptSentViaSmsAt' => ['receipt_sent_via_sms_at' => $receipt->getReceiptSentViaSmsAt()],
                    'smsUuid' => ['sms_uuid' => $receipt->getSmsUuid()],
                ]));
        }

        $receipt->markAsPersisted();
    }

    protected function model(): string
    {
        return OrderReceiptModel::class;
    }
}
