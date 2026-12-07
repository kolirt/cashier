<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\DeleteCashRegister;

final readonly class DeleteCashRegisterInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
