<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\CallCenter\GetClientCard;

use App\Application\Contexts\Crm\Clients\Shared\ClientResponse;
use App\Shared\DTOs\DtoResponse;

/**
 * The operator client card: the resolved client profile (or null for a new
 * caller), their delivery addresses, loyalty balances and recent orders —
 * everything the operator needs to greet the caller and start an order.
 */
final readonly class ClientCardResponse extends DtoResponse
{
    /**
     * @param  list<array<string, mixed>>  $addresses
     * @param  list<array<string, mixed>>  $balances
     * @param  list<array<string, mixed>>  $orders
     */
    public function __construct(
        public string $phone,
        public ?ClientResponse $client,
        public array $addresses,
        public array $balances,
        public array $orders,
    ) {}

    public function toArray(): array
    {
        return [
            'phone' => $this->phone,
            'client' => $this->client?->toArray(),
            'addresses' => $this->addresses,
            'balances' => $this->balances,
            'orders' => $this->orders,
        ];
    }
}
