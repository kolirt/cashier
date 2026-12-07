<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\ClientAddress;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;

interface ClientAddressRepositoryInterface
{
    /**
     * Read projection of a client's addresses for the detail view.
     *
     * @return list<array<string, mixed>>
     */
    public function forClient(ClientId $clientId): array;
}
