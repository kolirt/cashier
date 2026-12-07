<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Checkout;

use App\Application\Contexts\Web\Orders\Shared\OrderResponse;
use App\Shared\DTOs\DtoResponse;

/**
 * The checkout outcome: the created order projection plus, for a WayForPay
 * order, the hosted-checkout payload the storefront POSTs to the gateway
 * (`null` for already-settled cash/card-on-site orders).
 */
final readonly class CheckoutResponse extends DtoResponse
{
    /**
     * @param  array<string, mixed>|null  $purchase
     */
    public function __construct(
        public OrderResponse $order,
        public ?array $purchase,
    ) {}

    public function toArray(): array
    {
        return [
            'order' => $this->order->toArray(),
            'purchase' => $this->purchase,
        ];
    }
}
