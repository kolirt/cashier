<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\GetCashRegister;

final readonly class GetCashRegisterInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
