<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\GetCategory;

final readonly class GetCategoryInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
