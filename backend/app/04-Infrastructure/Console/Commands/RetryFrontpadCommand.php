<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Commands;

use App\Infrastructure\Jobs\Frontpad\SendOrderToFrontpadJob;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Fallback re-sender for orders that were paid but never reached Frontpad (a
 * lost dispatch, a crashed worker, a missing token at the time). Runs on a
 * schedule. First clears stale send semaphores (a worker that died mid-send),
 * then re-dispatches every paid, not-yet-sent, idle order older than the
 * threshold. The job stays idempotent, so re-dispatching is always safe.
 */
final class RetryFrontpadCommand extends Command
{
    protected $signature = 'orders:retry-frontpad {--minutes=5 : Only orders older than this many minutes}';

    protected $description = 'Re-dispatch paid orders that were not delivered to Frontpad';

    public function handle(): int
    {
        $threshold = Carbon::now()->subMinutes((int) $this->option('minutes'));

        // Release stale semaphores left by a worker that died mid-send.
        OrderModel::query()
            ->where('payment_status', 'success')
            ->whereNull('frontpad_number')
            ->where('frontpad_sending', true)
            ->where('frontpad_sending_at', '<', $threshold)
            ->update(['frontpad_sending' => false]);

        $stuck = OrderModel::query()
            ->select('id')
            ->where('payment_status', 'success')
            ->whereNull('frontpad_number')
            ->where('frontpad_sending', false)
            ->where('created_at', '<', $threshold)
            ->get();

        foreach ($stuck as $order) {
            SendOrderToFrontpadJob::dispatch(Ulid::fromBinary($order->id)->getValueAsString());
        }

        $this->info(sprintf('Re-dispatched %d stuck order(s) to Frontpad.', $stuck->count()));

        return self::SUCCESS;
    }
}
