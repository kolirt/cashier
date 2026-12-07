<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\ToggleProductActive;

final readonly class ToggleProductActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
