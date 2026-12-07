<?php

declare(strict_types=1);

namespace App\Infrastructure\Listeners\Frontpad;

use App\Domain\Ordering\Entities\Order\Events\OrderWasCreated;
use App\Domain\Ordering\Entities\Order\Events\OrderWasPaid;
use App\Infrastructure\Jobs\Frontpad\SendOrderToFrontpadJob;

/**
 * Queues a Frontpad send once an order is paid. Reacts both to OrderWasPaid
 * (WayForPay webhook) and to OrderWasCreated (cash orders are born paid). The
 * job itself is idempotent, so a double-fire is harmless. Never sends an
 * unpaid order.
 */
final readonly class SendOrderToFrontpadListener
{
    public function handle(OrderWasCreated|OrderWasPaid $event): void
    {
        if (!$event->order->isPaid()) {
            return;
        }

        SendOrderToFrontpadJob::dispatch($event->order->getId()->getValueAsString());
    }
}
