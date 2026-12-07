<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\GetClient;

use App\Application\Contexts\Crm\Clients\Shared\ClientResponse;
use App\Shared\DTOs\DtoResponse;

final readonly class ClientDetailResponse extends DtoResponse
{
    /**
     * @param  list<array<string, mixed>>  $addresses
     * @param  list<array<string, mixed>>  $receivers
     * @param  list<array<string, mixed>>  $balances
     * @param  list<array<string, mixed>>  $transactions
     */
    public function __construct(
        public ClientResponse $client,
        public array $addresses,
        public array $receivers,
        public array $balances,
        public array $transactions,
    ) {}

    public function toArray(): array
    {
        return [
            ...$this->client->toArray(),
            'addresses' => $this->addresses,
            'receivers' => $this->receivers,
            'balances' => $this->balances,
            'transactions' => $this->transactions,
        ];
    }
}
