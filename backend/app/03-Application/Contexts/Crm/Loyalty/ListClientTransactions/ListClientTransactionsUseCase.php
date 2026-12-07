<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\ListClientTransactions;

use App\Application\Contexts\Crm\Loyalty\ListClientTransactions\Response\ClientTransactionListResponse;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientTransaction\ClientTransactionRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class ListClientTransactionsUseCase
{
    public function __construct(
        private ClientRepositoryInterface $clients,
        private ClientTransactionRepositoryInterface $transactions,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListClientTransactionsQuery $query): ClientTransactionListResponse
    {
        $clientId = ClientId::fromString($query->clientId);

        $client = $this->clients->find($clientId);

        if (is_null($client)) {
            throw EntityNotFoundException::create('Client', $query->clientId);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($query->actingUserId),
            PermissionSection::Loyalty,
            PermissionAction::View,
            scopeShopId: $client->getShopId(),
        );

        return ClientTransactionListResponse::fromResult(
            $this->transactions->paginateForClient($clientId, $query->page, $query->perPage),
        );
    }
}
