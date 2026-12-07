<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\GetProduct;

final readonly class GetProductInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
