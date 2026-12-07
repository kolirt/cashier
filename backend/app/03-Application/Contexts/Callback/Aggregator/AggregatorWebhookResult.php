<?php

declare(strict_types=1);

namespace App\Application\Contexts\Callback\Aggregator;

/**
 * Outcome of ingesting an aggregator webhook. When {@see $processIncomingId} is
 * set, the caller (the infrastructure controller) dispatches the processing job
 * for that stored incoming order — keeping queue dispatch out of the use case.
 */
final readonly class AggregatorWebhookResult
{
    public function __construct(
        public string $status,
        public ?string $processIncomingId = null,
    ) {}
}
