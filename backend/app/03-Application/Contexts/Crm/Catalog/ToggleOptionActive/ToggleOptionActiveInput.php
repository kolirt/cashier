<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ToggleOptionActive;

final readonly class ToggleOptionActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
