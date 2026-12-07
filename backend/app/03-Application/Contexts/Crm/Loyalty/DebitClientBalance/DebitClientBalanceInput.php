<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\DebitClientBalance;

final readonly class DebitClientBalanceInput
{
    public function __construct(
        public string $actingUserId,
        public string $clientId,
        public string $balanceTypeId,
        public int $amount,
        public ?string $note,
    ) {}
}
