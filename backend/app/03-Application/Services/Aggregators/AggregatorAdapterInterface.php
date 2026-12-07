<?php

declare(strict_types=1);

namespace App\Application\Services\Aggregators;

use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\ShopManagement\Entities\Shop\Shop;

/**
 * Port for a delivery aggregator (Glovo, Bolt, …). One adapter per aggregator,
 * registered in {@see AggregatorRegistry}. A new aggregator is added by writing
 * an adapter and registering it — the webhook controller and the processing job
 * stay generic.
 */
interface AggregatorAdapterInterface
{
    public function type(): AggregatorType;

    /**
     * The aggregator's order code (`order_code`) — the idempotency key. Null
     * when the payload carries none (the webhook then ignores it).
     *
     * @param  array<string, mixed>  $payload
     */
    public function extractExternalCode(array $payload): ?string;

    /**
     * Whether this webhook is a cancellation (carries a cancel reason).
     *
     * @param  array<string, mixed>  $payload
     */
    public function isCancellation(array $payload): bool;

    /**
     * Normalize a raw webhook payload into an order draft. Throws a
     * DomainException when the payload cannot be resolved (unknown store, no
     * payment method, …).
     *
     * @param  array<string, mixed>  $payload
     */
    public function parse(array $payload, Shop $shop): AggregatorOrderDraft;
}
