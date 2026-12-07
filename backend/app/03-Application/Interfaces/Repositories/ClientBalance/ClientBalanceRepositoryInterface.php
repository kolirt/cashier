<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\ClientBalance;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Loyalty\Entities\BalanceType\ValueObjects\BalanceTypeId;
use App\Domain\Loyalty\Entities\ClientBalance\ClientBalance;

interface ClientBalanceRepositoryInterface
{
    public function findFor(ClientId $clientId, BalanceTypeId $balanceTypeId): ?ClientBalance;

    /** @return list<ClientBalance> */
    public function forClient(ClientId $clientId): array;

    public function save(ClientBalance $balance): void;

    public function lockForUpdate(): static;
}
