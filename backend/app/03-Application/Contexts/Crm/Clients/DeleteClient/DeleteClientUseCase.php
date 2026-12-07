<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\DeleteClient;

use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Clients\Entities\Client\Contexts\ClientCrmContext;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteClientUseCase
{
    public function __construct(
        private ClientRepositoryInterface $clients,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteClientInput $input): void
    {
        $clientId = ClientId::fromString($input->id);

        $client = $this->clients->find($clientId);

        if (is_null($client)) {
            throw EntityNotFoundException::create('Client', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Clients,
            PermissionAction::Delete,
            scopeShopId: $client->getShopId(),
        );

        $client = $this->transaction->execute(function () use ($input, $clientId) {
            $client = $this->clients->lockForUpdate()->find($clientId);

            if (is_null($client)) {
                throw EntityNotFoundException::create('Client', $input->id);
            }

            $this->clients->delete($clientId);

            return $client;
        });

        (new ClientCrmContext($client))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$client]);
    }
}
