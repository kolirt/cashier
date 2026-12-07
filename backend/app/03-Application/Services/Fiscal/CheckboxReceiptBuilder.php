<?php

declare(strict_types=1);

namespace App\Application\Services\Fiscal;

use App\Domain\Fiscal\Entities\OrderReceipt\OrderReceipt;
use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\Ordering\Entities\Order\OrderProduct;

/**
 * Builds the Checkbox `receipts/sell` request body from an order and its receipt
 * row. SELL and RETURN share the shape and differ only by `goods[].is_return`.
 * Money is in cents throughout; the payment kind is derived from the origin
 * payment type code.
 */
final readonly class CheckboxReceiptBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(Order $order, OrderReceipt $receipt): array
    {
        $isReturn = $receipt->isReturn();

        $goods = array_map(
            fn (OrderProduct $product) => [
                'good' => [
                    'code' => $product->productVariationId->getValueAsString(),
                    'name' => $product->name,
                    'price' => $product->unitPrice->getValue(),
                ],
                'quantity' => (float) $product->quantity,
                'is_return' => $isReturn,
            ],
            $order->getProducts(),
        );

        $body = [
            'goods' => $goods,
            'payments' => [$this->payment($receipt->getPaymentType(), $receipt->getTotal())],
        ];

        if ($receipt->getDiscount() > 0) {
            $body['discounts'] = [[
                'type' => 'DISCOUNT',
                'mode' => 'VALUE',
                'value' => $receipt->getDiscount(),
            ]];
        }

        return $body;
    }

    /**
     * @return array<string, mixed>
     */
    private function payment(string $paymentType, int $valueCents): array
    {
        if (strtolower($paymentType) === 'cash') {
            return ['type' => 'CASH', 'value' => $valueCents, 'label' => 'Готівка'];
        }

        return ['type' => 'CASHLESS', 'value' => $valueCents, 'label' => 'Безготівка'];
    }
}
