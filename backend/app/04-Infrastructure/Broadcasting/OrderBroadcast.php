<?php

declare(strict_types=1);

namespace App\Infrastructure\Broadcasting;

use App\Domain\Ordering\Entities\Order\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Real-time notification for the operators' order board. Broadcast on the
 * per-shop private channel `orders.shop.{shopId}` whenever an order is created,
 * its payment settles, or its Frontpad status changes. The payload is compact —
 * enough for the board to add/patch a row without a refetch.
 */
final class OrderBroadcast implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $shopId,
        public string $type,
        public array $payload,
    ) {}

    public static function fromOrder(Order $order, string $type): self
    {
        return new self(
            shopId: $order->getShopId()->getValueAsString(),
            type: $type,
            payload: [
                'id' => $order->getId()->getValueAsString(),
                'type' => $type,
                'status' => $order->getStatus()->getValue(),
                'payment_status' => $order->getPaymentStatus()->getValue(),
                'frontpad_number' => $order->getFrontpadNumber(),
                'frontpad_code' => $order->getLastFrontpadCode(),
                'total' => $order->getTotals()->total->getValue(),
                'created_at' => $order->getCreatedAt()->format('c'),
            ],
        );
    }

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('orders.shop.'.$this->shopId)];
    }

    public function broadcastAs(): string
    {
        return 'order.changed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
