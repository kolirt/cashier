<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Infrastructure\Services\Checkbox\CheckboxSchedule;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Throwable;

final class ScheduleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            // Fallback re-send of paid orders that never reached Frontpad.
            $schedule->command('orders:retry-frontpad')
                ->everyFiveMinutes()
                ->withoutOverlapping();

            // Fiscalization: dispatch signing jobs for pending receipts.
            $schedule->command('checkbox:sign-receipts')
                ->everyFiveMinutes()
                ->withoutOverlapping();

            // Re-process aggregator webhooks that never became an order.
            $schedule->command('aggregators:retry')
                ->everyTwoMinutes()
                ->withoutOverlapping();

            // Daily shift close (with incasation). The exact time is
            // configurable via SystemSettings (`checkbox.close_at`).
            $schedule->command('checkbox:close-shifts')
                ->dailyAt($this->closeAt())
                ->withoutOverlapping();
        });
    }

    private function closeAt(): string
    {
        try {
            return $this->app->make(CheckboxSchedule::class)->closeAt();
        } catch (Throwable $e) {
            return CheckboxSchedule::DEFAULT_CLOSE_AT;
        }
    }
}
