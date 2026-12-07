<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

use App\Shared\Entities\Entity;

interface EventDispatcherInterface
{
    public function dispatch(object $event): void;

    /**
     * Dispatches every event extracted from the given list. Each element may be:
     *   - an Entity — its `releaseEvents()` are dispatched
     *   - an array — recursively flattened
     *   - null — skipped
     *   - any other object — dispatched as-is (already a domain event)
     *
     * @param  array<Entity|array<mixed>|object|null>  $items
     */
    public function dispatchAll(array $items): void;
}
