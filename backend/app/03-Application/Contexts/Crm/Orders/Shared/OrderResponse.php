<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Orders\Shared;

use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\Ordering\Entities\Order\OrderProduct;
use App\Shared\DTOs\DtoResponse;

/**
 * Back-office projection of an order for the operators' board — the storefront
 * shape plus shop id and the full Frontpad sync state.
 */
final readonly class OrderResponse extends DtoResponse
{
    public function __construct(
        public Order $order,
    ) {}

    public static function fromEntity(Order $order): self
    {
        return new self($order);
    }

    public function toArray(): array
    {
        $order = $this->order;
        $totals = $order->getTotals();
        $delivery = $order->getDelivery();
        $customer = $order->getCustomer();
        $address = $order->getAddress();
        $payment = $order->getPayment();
        $geo = $order->getGeo();

        return [
            'id' => $order->getId()->getValueAsString(),
            'status' => $order->getStatus()->getValue(),
            'payment_status' => $order->getPaymentStatus()->getValue(),
            'shop_id' => $order->getShopId()->getValueAsString(),
            'region_id' => $order->getRegionId()->getValueAsString(),
            'zone_id' => $order->getZoneId()?->getValueAsString(),
            'kitchen_id' => $order->getKitchenId()?->getValueAsString(),
            'client_id' => $order->getClientId()?->getValueAsString(),
            'customer' => [
                'phone' => $customer->phone,
                'first_name' => $customer->firstName,
                'email' => $customer->email,
            ],
            'geo' => [
                'lat' => $geo->lat,
                'lng' => $geo->lng,
            ],
            'address' => [
                'city_id' => $address->cityId,
                'street' => $address->street,
                'house' => $address->house,
                'flat' => $address->flat,
                'porch' => $address->porch,
                'code' => $address->code,
                'floor' => $address->floor,
                'comment' => $address->comment,
            ],
            'delivery' => [
                'type' => $delivery->type->getValue(),
                'date' => $delivery->date,
                'time' => $delivery->time,
            ],
            'payment' => [
                'method_id' => $payment->methodId->getValueAsString(),
                'code' => $payment->code,
                'name' => $payment->name,
            ],
            'totals' => [
                'subtotal' => $totals->subtotal->getValue(),
                'discount' => $totals->discount->getValue(),
                'delivery_price' => $totals->deliveryPrice->getValue(),
                'certificate_amount' => $totals->certificateAmount->getValue(),
                'bonus_amount' => $totals->bonusAmount->getValue(),
                'total' => $totals->total->getValue(),
            ],
            'frontpad' => [
                'id' => $order->getFrontpadId(),
                'number' => $order->getFrontpadNumber(),
                'sending' => $order->isFrontpadSending(),
                'sending_at' => $order->getFrontpadSendingAt()?->format('c'),
                'last_code' => $order->getLastFrontpadCode(),
                'sent' => $order->isSentToFrontpad(),
            ],
            'need_receipt' => $order->getNeedReceipt(),
            'auto_confirm' => $order->getAutoConfirm(),
            'person_count' => $order->getPersonCount(),
            'products' => array_map(
                static fn (OrderProduct $product) => [
                    'id' => $product->id->getValueAsString(),
                    'product_variation_id' => $product->productVariationId->getValueAsString(),
                    'product_id' => $product->productId?->getValueAsString(),
                    'name' => $product->name,
                    'unit_price' => $product->unitPrice->getValue(),
                    'quantity' => $product->quantity,
                    'total' => $product->total->getValue(),
                    'discount_amount' => $product->discountAmount->getValue(),
                    'discount_source' => $product->discountSource->getValue(),
                    'discount_source_id' => $product->discountSourceId,
                ],
                $order->getProducts(),
            ),
            'createdAt' => $order->getCreatedAt()->format('c'),
            'updatedAt' => $order->getUpdatedAt()->format('c'),
        ];
    }
}
