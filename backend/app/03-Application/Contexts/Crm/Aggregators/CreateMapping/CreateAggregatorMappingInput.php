<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\CreateMapping;

final readonly class CreateAggregatorMappingInput
{
    public function __construct(
        public string $actingUserId,
        public string $aggregator,
        public string $shopId,
        public string $externalCode,
        public ?string $productVariationId,
        public ?string $frontpadCode,
    ) {}
}
