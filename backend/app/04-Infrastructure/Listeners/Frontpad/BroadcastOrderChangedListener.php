<?php

declare(strict_types=1);

namespace App\Infrastructure\Listeners\Frontpad;

use App\Domain\Ordering\Entities\Order\Events\OrderWasCreated;
use App\Domain\Ordering\Entities\Order\Events\OrderWasPaid;
use App\Infrastructure\Broadcasting\OrderBroadcast;

/**
 * Pushes order lifecycle changes to the operators' board: a `created` event
 * when the order is placed, an `updated` event when its payment settles.
 */
final readonly class BroadcastOrderChangedListener
{
    public function handle(OrderWasCreated|OrderWasPaid $event): void
    {
        $type = $event instanceof OrderWasCreated ? 'created' : 'updated';

        event(OrderBroadcast::fromOrder($event->order, $type));
    }
}
