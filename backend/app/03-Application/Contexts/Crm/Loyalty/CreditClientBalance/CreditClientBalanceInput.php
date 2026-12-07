<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\CreditClientBalance;

final readonly class CreditClientBalanceInput
{
    public function __construct(
        public string $actingUserId,
        public string $clientId,
        public string $balanceTypeId,
        public int $amount,
        public ?string $note,
    ) {}
}
