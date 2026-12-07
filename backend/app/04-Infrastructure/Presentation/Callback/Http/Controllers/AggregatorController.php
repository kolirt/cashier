<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Callback\Http\Controllers;

use App\Application\Contexts\Callback\Aggregator\HandleAggregatorWebhookUseCase;
use App\Infrastructure\Jobs\Aggregators\ProcessAggregatorOrderJob;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Generic aggregator order webhook: `POST /api/callback/{aggregator}/{shop}`.
 * The controller stays aggregator-agnostic — the use case resolves the adapter
 * by the `{aggregator}` key and the shop by the `{shop}` param (ULID or domain).
 * A new aggregator needs only an adapter, not a new route.
 */
final readonly class AggregatorController
{
    public function handle(
        Request $request,
        string $aggregator,
        string $shop,
        HandleAggregatorWebhookUseCase $useCase,
    ): Response {
        $payload = $request->json()->all();

        if ($payload === []) {
            $payload = $request->all();
        }

        $result = $useCase->execute($aggregator, $shop, $payload);

        if (!is_null($result->processIncomingId)) {
            ProcessAggregatorOrderJob::dispatch($result->processIncomingId);
        }

        return response('OK');
    }
}
