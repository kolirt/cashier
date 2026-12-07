<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\ToggleClientActive;

use App\Application\Contexts\Crm\Clients\Shared\ClientResponse;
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

final readonly class ToggleClientActiveUseCase
{
    public function __construct(
        private ClientRepositoryInterface $clients,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(ToggleClientActiveInput $input): ClientResponse
    {
        $clientId = ClientId::fromString($input->id);

        $client = $this->clients->find($clientId);

        if (is_null($client)) {
            throw EntityNotFoundException::create('Client', $input->id);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Clients,
            PermissionAction::Update,
            scopeShopId: $client->getShopId(),
        );

        $client = $this->transaction->execute(function () use ($input, $clientId) {
            $client = $this->clients->lockForUpdate()->find($clientId);

            if (is_null($client)) {
                throw EntityNotFoundException::create('Client', $input->id);
            }

            (new ClientCrmContext($client))
                ->toggleActive()
                ->recordUpdated();

            $this->clients->save($client);

            return $client;
        });

        $this->eventDispatcher->dispatchAll([$client]);

        return ClientResponse::fromEntity($client);
    }
}
