<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ToggleCategoryActive;

final readonly class ToggleCategoryActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
