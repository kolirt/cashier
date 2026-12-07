<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Account\GetBalances;

use App\Application\Interfaces\Repositories\BalanceType\BalanceTypeRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientBalance\ClientBalanceRepositoryInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\ClientBalance\ClientBalance;

/**
 * The authenticated client's loyalty balances, one row per program, annotated
 * with the program name.
 */
final readonly class GetBalancesUseCase
{
    public function __construct(
        private ClientBalanceRepositoryInterface $balances,
        private BalanceTypeRepositoryInterface $balanceTypes,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function execute(string $clientId): array
    {
        return array_map(function (ClientBalance $balance) {
            $type = $this->balanceTypes->find($balance->getBalanceTypeId());

            return [
                'balance_type_id' => $balance->getBalanceTypeId()->getValueAsString(),
                'name' => $type?->getName()->toArray(),
                'balance' => $balance->getBalance()->getValue(),
            ];
        }, $this->balances->forClient(ClientId::fromString($clientId)));
    }
}
