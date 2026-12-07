<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\GetTag;

final readonly class GetTagInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
