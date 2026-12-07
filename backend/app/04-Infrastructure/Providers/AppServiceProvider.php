<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Infrastructure\Console\Commands\CloseShiftsCommand;
use App\Infrastructure\Console\Commands\EntityIdeHelperCommand;
use App\Infrastructure\Console\Commands\Legacy\MigrateCatalogCommand;
use App\Infrastructure\Console\Commands\Legacy\MigrateKitchenFrontpadCommand;
use App\Infrastructure\Console\Commands\Legacy\MigrateZonesCommand;
use App\Infrastructure\Console\Commands\MakeDomainEntityCommand;
use App\Infrastructure\Console\Commands\MakeUseCaseCommand;
use App\Infrastructure\Console\Commands\RetryAggregatorOrdersCommand;
use App\Infrastructure\Console\Commands\RetryFrontpadCommand;
use App\Infrastructure\Console\Commands\SignReceiptsCommand;
use App\Infrastructure\Console\Commands\SyncContentPagesCommand;
use App\Infrastructure\Console\Commands\SyncPermissionsCommand;
use App\Infrastructure\Persistence\Seeders\DatabaseSeeder;
use DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->commands([
            EntityIdeHelperCommand::class,
            MakeDomainEntityCommand::class,
            MakeUseCaseCommand::class,
            SyncPermissionsCommand::class,
            SyncContentPagesCommand::class,
            RetryFrontpadCommand::class,
            RetryAggregatorOrdersCommand::class,
            SignReceiptsCommand::class,
            CloseShiftsCommand::class,
            MigrateCatalogCommand::class,
            MigrateZonesCommand::class,
            MigrateKitchenFrontpadCommand::class,
        ]);

        if (!class_exists(\Database\Seeders\DatabaseSeeder::class)) {
            class_alias(DatabaseSeeder::class, \Database\Seeders\DatabaseSeeder::class);
        }
    }

    public function boot(): void
    {
        if (isLocal()) {
            DB::enableQueryLog();
        }

        $this->loadMigrationsFrom(
            app_path('Persistence/Migrations'),
        );
    }
}
