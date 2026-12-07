<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\ToggleCrmUserActive;

final readonly class ToggleCrmUserActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
