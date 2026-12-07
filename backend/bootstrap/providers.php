<?php

declare(strict_types=1);

use App\Infrastructure\Providers\AppServiceProvider;
use App\Infrastructure\Providers\BlueprintServiceProvider;
use App\Infrastructure\Providers\DomainServiceProvider;
use App\Infrastructure\Providers\EventServiceProvider;
use App\Infrastructure\Providers\HorizonServiceProvider;
use App\Infrastructure\Providers\ScheduleServiceProvider;

return [
    AppServiceProvider::class,
    BlueprintServiceProvider::class,
    DomainServiceProvider::class,
    EventServiceProvider::class,
    HorizonServiceProvider::class,
    ScheduleServiceProvider::class,
];
