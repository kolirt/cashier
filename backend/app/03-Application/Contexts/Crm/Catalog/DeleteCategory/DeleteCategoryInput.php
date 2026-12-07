<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\DeleteCategory;

final readonly class DeleteCategoryInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
