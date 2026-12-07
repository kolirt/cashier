<?php

declare(strict_types=1);

namespace App\Shared\Entities\Traits;

trait HasDomainEvents
{
    /** @var array<object> */
    protected array $domainEvents = [];

    /** @return array<object> */
    public function releaseEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }

    public function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }
}
