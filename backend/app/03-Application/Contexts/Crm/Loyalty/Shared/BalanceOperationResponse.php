<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\Shared;

use App\Domain\Loyalty\Entities\ClientBalance\ClientBalance;
use App\Shared\DTOs\DtoResponse;

final readonly class BalanceOperationResponse extends DtoResponse
{
    public function __construct(
        public string $clientId,
        public string $balanceTypeId,
        public int $balance,
    ) {}

    public static function fromBalance(ClientBalance $balance): self
    {
        return new self(
            clientId: $balance->getClientId()->getValueAsString(),
            balanceTypeId: $balance->getBalanceTypeId()->getValueAsString(),
            balance: $balance->getBalance()->getValue(),
        );
    }

    public function toArray(): array
    {
        return [
            'client_id' => $this->clientId,
            'balance_type_id' => $this->balanceTypeId,
            'balance' => $this->balance,
        ];
    }
}
