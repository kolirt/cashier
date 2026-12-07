<?php

declare(strict_types=1);

namespace App\Domain\Fiscal\Entities\OrderReceipt;

use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\Fiscal\Entities\OrderReceipt\Enums\ReceiptType;
use App\Domain\Fiscal\Entities\OrderReceipt\ValueObjects\OrderReceiptId;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

/**
 * A single fiscal receipt attached to an order. Born unsigned (`receiptUid`
 * null); the sign pipeline raises the `sending` semaphore, signs it on the
 * cash register and records the `receiptUid`. A receipt superseded before it
 * is signed is `canceled`. SELL and RETURN differ only by `type`.
 */
final class OrderReceipt extends Entity
{
    public function __construct(
        protected OrderReceiptId $id,
        protected OrderId $orderId,
        protected CashRegisterId $cashRegisterId,
        protected ShopId $shopId,
        protected ReceiptType $type,
        protected string $paymentType,
        protected int $discount,
        protected int $total,
        protected ?string $receiptUid,
        protected ?DateTimeImmutable $receiptCreatedAt,
        protected bool $sending,
        protected ?DateTimeImmutable $sendingAt,
        protected bool $canceled,
        protected bool $needReceipt,
        protected ?DateTimeImmutable $receiptSentViaEmailAt,
        protected ?DateTimeImmutable $receiptSentViaSmsAt,
        protected ?string $smsUuid,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        OrderId $orderId,
        CashRegisterId $cashRegisterId,
        ShopId $shopId,
        ReceiptType $type,
        string $paymentType,
        int $discount,
        int $total,
        bool $needReceipt,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: OrderReceiptId::generate(),
            orderId: $orderId,
            cashRegisterId: $cashRegisterId,
            shopId: $shopId,
            type: $type,
            paymentType: $paymentType,
            discount: $discount,
            total: $total,
            receiptUid: null,
            receiptCreatedAt: null,
            sending: false,
            sendingAt: null,
            canceled: false,
            needReceipt: $needReceipt,
            receiptSentViaEmailAt: null,
            receiptSentViaSmsAt: null,
            smsUuid: null,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->markAsCreated();

        return $entity;
    }

    public function isSigned(): bool
    {
        return !is_null($this->receiptUid);
    }

    public function isSending(): bool
    {
        return $this->sending;
    }

    public function isCanceled(): bool
    {
        return $this->canceled;
    }

    public function isReturn(): bool
    {
        return $this->type->isReturn();
    }

    public function markSending(): void
    {
        $this->changeSending(true);
        $this->changeSendingAt(new DateTimeImmutable);
    }

    public function clearSending(): void
    {
        $this->changeSending(false);
    }

    public function markSigned(string $receiptUid): void
    {
        $this->changeReceiptUid($receiptUid);
        $this->changeReceiptCreatedAt(new DateTimeImmutable);
        $this->changeSending(false);
    }

    public function cancel(): void
    {
        $this->changeCanceled(true);
    }

    public function markEmailSent(): void
    {
        $this->changeReceiptSentViaEmailAt(new DateTimeImmutable);
    }

    public function markSmsSent(string $uuid): void
    {
        $this->changeReceiptSentViaSmsAt(new DateTimeImmutable);
        $this->changeSmsUuid($uuid);
    }

    protected function changeable(): array
    {
        return [
            'receiptUid',
            'receiptCreatedAt',
            'sending',
            'sendingAt',
            'canceled',
            'receiptSentViaEmailAt',
            'receiptSentViaSmsAt',
            'smsUuid',
        ];
    }
}
