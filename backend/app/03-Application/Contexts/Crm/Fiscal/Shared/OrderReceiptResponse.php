<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\Shared;

use App\Domain\Fiscal\Entities\OrderReceipt\OrderReceipt;
use App\Shared\DTOs\DtoResponse;

/**
 * The fiscal status of an order receipt (used to show a receipt's state on an
 * order in the CRM and to acknowledge a RETURN request).
 */
final readonly class OrderReceiptResponse extends DtoResponse
{
    public function __construct(
        public string $id,
        public string $orderId,
        public string $cashRegisterId,
        public string $type,
        public string $paymentType,
        public int $discount,
        public int $total,
        public ?string $receiptUid,
        public bool $signed,
        public bool $canceled,
        public bool $needReceipt,
        public ?string $receiptCreatedAt,
        public ?string $emailSentAt,
        public ?string $smsSentAt,
        public string $createdAt,
    ) {}

    public static function fromEntity(OrderReceipt $receipt): self
    {
        return new self(
            id: $receipt->getId()->getValueAsString(),
            orderId: $receipt->getOrderId()->getValueAsString(),
            cashRegisterId: $receipt->getCashRegisterId()->getValueAsString(),
            type: $receipt->getType()->getValue(),
            paymentType: $receipt->getPaymentType(),
            discount: $receipt->getDiscount(),
            total: $receipt->getTotal(),
            receiptUid: $receipt->getReceiptUid(),
            signed: $receipt->isSigned(),
            canceled: $receipt->isCanceled(),
            needReceipt: $receipt->getNeedReceipt(),
            receiptCreatedAt: $receipt->getReceiptCreatedAt()?->format('c'),
            emailSentAt: $receipt->getReceiptSentViaEmailAt()?->format('c'),
            smsSentAt: $receipt->getReceiptSentViaSmsAt()?->format('c'),
            createdAt: $receipt->getCreatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->orderId,
            'cash_register_id' => $this->cashRegisterId,
            'type' => $this->type,
            'payment_type' => $this->paymentType,
            'discount' => $this->discount,
            'total' => $this->total,
            'receipt_uid' => $this->receiptUid,
            'signed' => $this->signed,
            'canceled' => $this->canceled,
            'need_receipt' => $this->needReceipt,
            'receipt_created_at' => $this->receiptCreatedAt,
            'email_sent_at' => $this->emailSentAt,
            'sms_sent_at' => $this->smsSentAt,
            'createdAt' => $this->createdAt,
        ];
    }
}
