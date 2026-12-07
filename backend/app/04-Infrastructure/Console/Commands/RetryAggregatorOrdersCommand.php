<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Commands;

use App\Application\Interfaces\Repositories\AggregatorIncomingOrder\AggregatorIncomingOrderRepositoryInterface;
use App\Infrastructure\Jobs\Aggregators\ProcessAggregatorOrderJob;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Fallback re-processor for aggregator webhooks that were stored but never
 * turned into an order (a lost dispatch, a crashed worker) — status `received`,
 * no linked order, and no error. Runs on a schedule. The processing job stays
 * idempotent, so re-dispatching is always safe.
 */
final class RetryAggregatorOrdersCommand extends Command
{
    protected $signature = 'aggregators:retry {--minutes=2 : Only incoming orders older than this many minutes}';

    protected $description = 'Re-dispatch aggregator webhooks that never became an order';

    public function handle(AggregatorIncomingOrderRepositoryInterface $incomingOrders): int
    {
        $threshold = Carbon::now()->subMinutes((int) $this->option('minutes'))->toDateTimeImmutable();

        $stuck = $incomingOrders->findStuck($threshold);

        foreach ($stuck as $incoming) {
            ProcessAggregatorOrderJob::dispatch($incoming->getId()->getValueAsString());
        }

        $this->info(sprintf('Re-dispatched %d stuck aggregator order(s).', count($stuck)));

        return self::SUCCESS;
    }
}
