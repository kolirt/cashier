<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\Contexts;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Ordering\Entities\Order\Enums\PaymentStatus;
use App\Domain\Ordering\Entities\Order\Events\OrderWasCreated;
use App\Domain\Ordering\Entities\Order\Events\OrderWasPaid;
use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\Ordering\Entities\Order\OrderProduct;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderAddress;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderCustomer;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderDelivery;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderGeo;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderPayment;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderTotals;
use App\Domain\Promo\ValueObjects\ManualDiscount;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneId;

/**
 * Behavioural facade over the Order aggregate: placement (records
 * OrderWasCreated) and payment settlement (records OrderWasPaid). Checkout and
 * the payment webhook drive the order exclusively through here.
 */
final readonly class OrderContext
{
    public function __construct(
        private Order $order,
    ) {}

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
        $order = Order::place(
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
            paymentStatus: $paymentStatus,
            needReceipt: $needReceipt,
            autoConfirm: $autoConfirm,
            personCount: $personCount,
            products: $products,
            aggregatorServiceLines: $aggregatorServiceLines,
            manualDiscount: $manualDiscount,
        );

        $order->recordEvent(new OrderWasCreated($order));

        return new self($order);
    }

    /**
     * @param  array<string, mixed>|null  $response
     */
    public function markPaid(?array $response = null): self
    {
        $this->order->markPaid($response);
        $this->order->recordEvent(new OrderWasPaid($this->order));

        return $this;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }
}
