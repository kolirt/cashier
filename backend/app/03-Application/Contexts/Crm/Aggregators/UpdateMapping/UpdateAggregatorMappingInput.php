<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\UpdateMapping;

final readonly class UpdateAggregatorMappingInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
        public ?string $productVariationId,
        public ?string $frontpadCode,
    ) {}
}
