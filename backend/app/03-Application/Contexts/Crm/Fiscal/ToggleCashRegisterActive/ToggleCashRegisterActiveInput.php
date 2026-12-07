<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\ToggleCashRegisterActive;

final readonly class ToggleCashRegisterActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
