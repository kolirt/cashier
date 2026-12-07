<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Ordering\Entities\Order\Enums\OrderStatus;
use App\Domain\Ordering\Entities\Order\Enums\PaymentStatus;
use App\Domain\Ordering\Entities\Order\Traits\OrderGuards;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderAddress;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderCustomer;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderDelivery;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderGeo;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderPayment;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderTotals;
use App\Domain\Promo\ValueObjects\ManualDiscount;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneId;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

/**
 * A storefront order aggregate. Created once by checkout with its full line
 * snapshot and money breakdown; afterwards only the payment lifecycle mutates
 * (payment status + gateway response, and the fulfillment status).
 *
 * @property-read list<OrderProduct> $products
 */
final class Order extends Entity
{
    use OrderGuards;

    /**
     * @param  list<OrderProduct>  $products
     */
    public function __construct(
        protected OrderId $id,
        protected ShopId $shopId,
        protected RegionId $regionId,
        protected ?ZoneId $zoneId,
        protected ?KitchenId $kitchenId,
        protected ?ClientId $clientId,
        protected OrderCustomer $customer,
        protected OrderGeo $geo,
        protected OrderAddress $address,
        protected OrderDelivery $delivery,
        protected OrderPayment $payment,
        protected OrderTotals $totals,
        protected OrderStatus $status,
        protected PaymentStatus $paymentStatus,
        protected ?array $paymentResponse,
        protected bool $needReceipt,
        protected bool $autoConfirm,
        protected int $personCount,
        protected array $products,
        protected ?array $aggregatorServiceLines,
        protected ?string $frontpadId,
        protected ?string $frontpadNumber,
        protected ?array $frontpadData,
        protected bool $frontpadSending,
        protected ?DateTimeImmutable $frontpadSendingAt,
        protected ?string $lastFrontpadCode,
        protected ?ManualDiscount $manualDiscount,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    /**
     * @param  list<OrderProduct>  $products
     */
    public static function place(
        ShopId $shopId,
        RegionId $regionId,
        ?ZoneId $zoneId,
        ?KitchenId $kitchenId,
        ?ClientId $clientId,
        OrderCustomer $customer,
        OrderGeo $geo,
        OrderAddress $address,
        OrderDelivery $delivery,
        OrderPayment $payment,
        OrderTotals $totals,
        PaymentStatus $paymentStatus,
        bool $needReceipt,
        bool $autoConfirm,
        int $personCount,
        array $products,
        ?array $aggregatorServiceLines = null,
        ?ManualDiscount $manualDiscount = null,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: OrderId::generate(),
            shopId: $shopId,
            regionId: $regionId,
            zoneId: $zoneId,
            kitchenId: $kitchenId,
            clientId: $clientId,
            customer: $customer,
            geo: $geo,
            address: $address,
            delivery: $delivery,
            payment: $payment,
            totals: $totals,
            status: $autoConfirm ? OrderStatus::Confirmed : OrderStatus::New,
            paymentStatus: $paymentStatus,
            paymentResponse: null,
            needReceipt: $needReceipt,
            autoConfirm: $autoConfirm,
            personCount: $personCount,
            products: array_values($products),
            aggregatorServiceLines: $aggregatorServiceLines,
            frontpadId: null,
            frontpadNumber: null,
            frontpadData: null,
            frontpadSending: false,
            frontpadSendingAt: null,
            lastFrontpadCode: null,
            manualDiscount: $manualDiscount,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    public function isPaid(): bool
    {
        return $this->paymentStatus === PaymentStatus::Success;
    }

    /**
     * @param  array<string, mixed>|null  $response
     */
    public function markPaid(?array $response = null): void
    {
        $this->changePaymentStatus(PaymentStatus::Success);
        $this->changePaymentResponse($response);
    }

    /**
     * @param  array<string, mixed>|null  $response
     */
    public function markPaymentFailed(?array $response = null): void
    {
        $this->changePaymentStatus(PaymentStatus::Error);
        $this->changePaymentResponse($response);
    }

    /**
     * Whether the order has already been accepted by Frontpad (both the
     * Frontpad id and human-facing number are known).
     */
    public function isSentToFrontpad(): bool
    {
        return !is_null($this->frontpadId) && !is_null($this->frontpadNumber);
    }

    public function isFrontpadSending(): bool
    {
        return $this->frontpadSending;
    }

    /**
     * Raise the send semaphore before dispatching to Frontpad.
     *
     * @param  array<string, mixed>|null  $payload
     */
    public function markFrontpadSending(?array $payload = null): void
    {
        $this->changeFrontpadSending(true);
        $this->changeFrontpadSendingAt(new DateTimeImmutable);

        if (!is_null($payload)) {
            $this->changeFrontpadData($payload);
        }
    }

    public function markFrontpadSent(string $orderId, string $orderNumber): void
    {
        $this->changeFrontpadId($orderId);
        $this->changeFrontpadNumber($orderNumber);
        $this->changeFrontpadSending(false);
    }

    public function markFrontpadFailed(): void
    {
        $this->changeFrontpadSending(false);
    }

    public function applyFrontpadStatus(string $code): void
    {
        $this->changeLastFrontpadCode($code);
    }

    /**
     * Whether this order was created from an aggregator (Glovo/Bolt) webhook —
     * it carries the synthetic Frontpad service lines (delivery/surcharge/fee/
     * default) the aggregator sends alongside the catalogue lines.
     */
    public function isAggregatorOrder(): bool
    {
        return !is_null($this->aggregatorServiceLines);
    }

    public function markCancelled(): void
    {
        $this->changeStatus(OrderStatus::Cancelled);
    }

    protected function changeable(): array
    {
        return [
            'status',
            'paymentStatus',
            'paymentResponse',
            'frontpadId',
            'frontpadNumber',
            'frontpadData',
            'frontpadSending',
            'frontpadSendingAt',
            'lastFrontpadCode',
        ];
    }
}
