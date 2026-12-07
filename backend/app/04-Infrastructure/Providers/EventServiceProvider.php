<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Domain\Ordering\Entities\Order\Events\OrderWasCreated;
use App\Domain\Ordering\Entities\Order\Events\OrderWasPaid;
use App\Infrastructure\Listeners\Frontpad\BroadcastOrderChangedListener;
use App\Infrastructure\Listeners\Frontpad\SendOrderToFrontpadListener;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Wires domain events to their infrastructure listeners. Domain events are
 * dispatched through the Laravel dispatcher (see EventDispatcher) after the
 * owning transaction commits, so listeners see committed state.
 */
final class EventServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(OrderWasCreated::class, SendOrderToFrontpadListener::class);
        Event::listen(OrderWasPaid::class, SendOrderToFrontpadListener::class);

        Event::listen(OrderWasCreated::class, BroadcastOrderChangedListener::class);
        Event::listen(OrderWasPaid::class, BroadcastOrderChangedListener::class);
    }
}
