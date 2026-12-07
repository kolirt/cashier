<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ToggleTagActive;

final readonly class ToggleTagActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
