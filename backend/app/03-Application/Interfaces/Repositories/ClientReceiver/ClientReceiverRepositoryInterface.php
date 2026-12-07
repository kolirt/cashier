<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\ClientReceiver;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;

interface ClientReceiverRepositoryInterface
{
    /**
     * Read projection of a client's saved receivers for the detail view.
     *
     * @return list<array<string, mixed>>
     */
    public function forClient(ClientId $clientId): array;
}
