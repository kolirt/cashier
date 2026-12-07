<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\ToggleBalanceTypeActive;

final readonly class ToggleBalanceTypeActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
