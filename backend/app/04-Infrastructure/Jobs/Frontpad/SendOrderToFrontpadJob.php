<?php

declare(strict_types=1);

namespace App\Infrastructure\Jobs\Frontpad;

use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Services\FrontpadClientInterface;
use App\Application\Services\Frontpad\FrontpadOrderPayloadBuilder;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Infrastructure\Broadcasting\OrderBroadcast;
use App\Shared\Queue\QueueType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Sends a paid order to Frontpad exactly once. Idempotent: it only sends when
 * the order has no Frontpad id/number yet and no send is already in flight. It
 * raises the send semaphore before the network call and lowers it afterwards;
 * a failure re-throws so Horizon retries with backoff (the semaphore is down,
 * so the retry re-sends cleanly).
 */
final class SendOrderToFrontpadJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    public function __construct(
        public readonly string $orderId,
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 30, 60, 120];
    }

    public function viaQueue(): string
    {
        return QueueType::Frontpad->getValue();
    }

    public function handle(
        OrderRepositoryInterface $orders,
        FrontpadClientInterface $client,
        FrontpadOrderPayloadBuilder $builder,
    ): void {
        $order = $orders->find(OrderId::fromString($this->orderId));

        if (is_null($order)) {
            return;
        }

        // Idempotency: already accepted, or a send is already in flight.
        if ($order->isSentToFrontpad() || $order->isFrontpadSending()) {
            return;
        }

        $payload = $builder->build($order);

        // Raise the semaphore (and snapshot the payload) before the call.
        $order->markFrontpadSending($payload);
        $orders->save($order);

        $result = $client->newOrder($payload);

        if (!$result->ok) {
            $order->markFrontpadFailed();
            $orders->save($order);

            Log::warning('Frontpad new_order failed', [
                'order_id' => $this->orderId,
                'error' => $result->error,
            ]);

            throw new RuntimeException('Frontpad new_order failed: '.(string) $result->error);
        }

        $order->markFrontpadSent(
            (string) $result->orderId,
            (string) $result->orderNumber,
        );
        $orders->save($order);

        event(OrderBroadcast::fromOrder($order, 'updated'));
    }
}
