<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\ToggleClientActive;

final readonly class ToggleClientActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
