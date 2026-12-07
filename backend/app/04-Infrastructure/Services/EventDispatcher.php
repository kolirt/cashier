<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Infrastructure\Jobs\Audit\LogDomainEventJob;
use App\Shared\Entities\Entity;
use App\Shared\Events\Event;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class EventDispatcher implements EventDispatcherInterface
{
    public function __construct(
        private Dispatcher $dispatcher,
    ) {}

    public function dispatchAll(array $items): void
    {
        foreach ($this->extractEvents($items) as $event) {
            $this->dispatch($event);
        }
    }

    public function dispatch(object $event): void
    {
        $this->dispatcher->dispatch($event);

        if ($event instanceof Event) {
            LogDomainEventJob::dispatch(
                $event->name(),
                $event->subjectType(),
                $event->subjectId(),
                $event->previousSnapshot(),
                $event->currentSnapshot(),
                $event->payload(),
                $event->occurredAt->format('c'),
            );
        }
    }

    /**
     * @param  array<mixed>  $items
     * @return iterable<object>
     */
    private function extractEvents(array $items): iterable
    {
        foreach ($items as $item) {
            if (is_null($item)) {
                continue;
            }

            if (is_array($item)) {
                yield from $this->extractEvents($item);

                continue;
            }

            if ($item instanceof Entity) {
                yield from $item->releaseEvents();

                continue;
            }

            yield $item;
        }
    }
}
