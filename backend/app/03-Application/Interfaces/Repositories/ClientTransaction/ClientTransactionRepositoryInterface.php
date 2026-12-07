<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\ClientTransaction;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\ClientTransaction\ClientTransaction;
use App\Shared\PaginatedResult;

interface ClientTransactionRepositoryInterface
{
    public function save(ClientTransaction $transaction): void;

    /** @return PaginatedResult<ClientTransaction> */
    public function paginateForClient(ClientId $clientId, int $page, int $perPage): PaginatedResult;

    /** @return list<ClientTransaction> */
    public function latestForClient(ClientId $clientId, int $limit): array;
}
