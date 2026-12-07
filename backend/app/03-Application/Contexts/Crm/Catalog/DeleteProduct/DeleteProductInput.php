<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\DeleteProduct;

final readonly class DeleteProductInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
