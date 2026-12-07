<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\ListMappings;

final readonly class ListAggregatorMappingsInput
{
    public function __construct(
        public string $actingUserId,
        public string $aggregator,
        public string $shopId,
    ) {}
}
