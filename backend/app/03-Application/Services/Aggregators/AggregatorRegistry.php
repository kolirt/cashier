<?php

declare(strict_types=1);

namespace App\Application\Services\Aggregators;

use App\Domain\Aggregators\Enums\AggregatorType;
use RuntimeException;

/**
 * Keyed registry of aggregator adapters. Adapters register themselves at boot;
 * the webhook resolves the adapter by the `{aggregator}` route key. Adding Bolt
 * is a matter of registering a BoltAdapter — no controller changes.
 */
final class AggregatorRegistry
{
    /** @var array<string, AggregatorAdapterInterface> */
    private array $adapters = [];

    public function register(AggregatorAdapterInterface $adapter): void
    {
        $this->adapters[$adapter->type()->getValue()] = $adapter;
    }

    public function forKey(string $key): ?AggregatorAdapterInterface
    {
        return $this->adapters[$key] ?? null;
    }

    public function for(AggregatorType $type): AggregatorAdapterInterface
    {
        $adapter = $this->adapters[$type->getValue()] ?? null;

        if (is_null($adapter)) {
            throw new RuntimeException(sprintf('No adapter registered for aggregator "%s".', $type->getValue()));
        }

        return $adapter;
    }
}
