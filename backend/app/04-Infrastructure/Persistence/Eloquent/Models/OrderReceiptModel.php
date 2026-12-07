<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\Fiscal\Entities\OrderReceipt\Enums\ReceiptType;
use App\Domain\Fiscal\Entities\OrderReceipt\OrderReceipt;
use App\Domain\Fiscal\Entities\OrderReceipt\ValueObjects\OrderReceiptId;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class OrderReceiptModel extends ModelWithUlid
{
    protected $table = 'order_receipts';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'order_id',
        'cash_register_id',
        'shop_id',
        'type',
        'payment_type',
        'discount',
        'total',
        'receipt_uid',
        'receipt_created_at',
        'sending',
        'sending_at',
        'canceled',
        'need_receipt',
        'receipt_sent_via_email_at',
        'receipt_sent_via_sms_at',
        'sms_uuid',
    ];

    protected $casts = [
        'type' => ReceiptType::class,
        'discount' => 'integer',
        'total' => 'integer',
        'receipt_created_at' => 'immutable_datetime',
        'sending' => 'boolean',
        'sending_at' => 'immutable_datetime',
        'canceled' => 'boolean',
        'need_receipt' => 'boolean',
        'receipt_sent_via_email_at' => 'immutable_datetime',
        'receipt_sent_via_sms_at' => 'immutable_datetime',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): OrderReceipt
    {
        return new OrderReceipt(
            id: OrderReceiptId::fromBinary($this->id),
            orderId: OrderId::fromBinary($this->order_id),
            cashRegisterId: CashRegisterId::fromBinary($this->cash_register_id),
            shopId: ShopId::fromBinary($this->shop_id),
            type: $this->type,
            paymentType: (string) $this->payment_type,
            discount: (int) $this->discount,
            total: (int) $this->total,
            receiptUid: $this->receipt_uid,
            receiptCreatedAt: is_null($this->receipt_created_at)
                ? null
                : DateTimeImmutable::createFromInterface($this->receipt_created_at),
            sending: (bool) $this->sending,
            sendingAt: is_null($this->sending_at)
                ? null
                : DateTimeImmutable::createFromInterface($this->sending_at),
            canceled: (bool) $this->canceled,
            needReceipt: (bool) $this->need_receipt,
            receiptSentViaEmailAt: is_null($this->receipt_sent_via_email_at)
                ? null
                : DateTimeImmutable::createFromInterface($this->receipt_sent_via_email_at),
            receiptSentViaSmsAt: is_null($this->receipt_sent_via_sms_at)
                ? null
                : DateTimeImmutable::createFromInterface($this->receipt_sent_via_sms_at),
            smsUuid: $this->sms_uuid,
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
