<?php

declare(strict_types=1);

namespace App\Infrastructure\Jobs\Aggregators;

use App\Application\Interfaces\Repositories\AggregatorIncomingOrder\AggregatorIncomingOrderRepositoryInterface;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Application\Services\Aggregators\AggregatorRegistry;
use App\Domain\Aggregators\Entities\AggregatorIncomingOrder\ValueObjects\AggregatorIncomingOrderId;
use App\Domain\Ordering\Entities\Order\Contexts\OrderContext;
use App\Domain\Ordering\Entities\Order\Enums\PaymentStatus;
use App\Shared\Queue\QueueType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;
use Throwable;

/**
 * Turns a stored aggregator webhook into an internal order. Idempotent: skips an
 * already-processed incoming record. The order is born paid (the aggregator has
 * already collected payment), so persisting it fires OrderWasCreated → the
 * Frontpad send → reactive fiscalization, exactly like a cash storefront order.
 */
final class ProcessAggregatorOrderJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly string $incomingId,
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function viaQueue(): string
    {
        return QueueType::Glovo->getValue();
    }

    public function handle(
        AggregatorIncomingOrderRepositoryInterface $incomingOrders,
        ShopRepositoryInterface $shops,
        AggregatorRegistry $registry,
        OrderRepositoryInterface $orders,
        TransactionInterface $transaction,
        EventDispatcherInterface $eventDispatcher,
    ): void {
        $incoming = $incomingOrders->find(AggregatorIncomingOrderId::fromString($this->incomingId));

        if (is_null($incoming) || $incoming->isProcessed()) {
            return;
        }

        try {
            $shop = $shops->find($incoming->getShopId());

            if (is_null($shop)) {
                throw new RuntimeException('Shop not found for incoming aggregator order.');
            }

            $adapter = $registry->for($incoming->getAggregator());
            $draft = $adapter->parse($incoming->getPayload(), $shop);

            $order = $transaction->execute(function () use ($draft, $orders, $incomingOrders, $incoming) {
                $order = OrderContext::place(
                    shopId: $draft->shopId,
                    regionId: $draft->regionId,
                    zoneId: null,
                    kitchenId: $draft->kitchenId,
                    clientId: null,
                    customer: $draft->customer,
                    geo: $draft->geo,
                    address: $draft->address,
                    delivery: $draft->delivery,
                    payment: $draft->payment,
                    totals: $draft->totals,
                    paymentStatus: PaymentStatus::Success,
                    needReceipt: false,
                    autoConfirm: false,
                    personCount: 1,
                    products: $draft->products,
                    aggregatorServiceLines: $draft->serviceLines,
                )->getOrder();

                $orders->save($order);

                $incoming->markProcessed($order->getId());
                $incomingOrders->save($incoming);

                return $order;
            });

            $eventDispatcher->dispatchAll([$order]);
        } catch (Throwable $e) {
            $incoming->markFailed($e->getMessage());
            $incomingOrders->save($incoming);

            throw $e;
        }
    }
}
