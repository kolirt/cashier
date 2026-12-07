<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Aggregators\DeleteMapping;

final readonly class DeleteAggregatorMappingInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
