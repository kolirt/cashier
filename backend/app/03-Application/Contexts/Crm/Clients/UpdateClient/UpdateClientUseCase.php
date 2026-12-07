<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\UpdateClient;

use App\Application\Contexts\Crm\Clients\Shared\ClientResponse;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Clients\Entities\Client\Contexts\ClientCrmContext;
use App\Domain\Clients\Entities\Client\ValueObjects\BirthDate;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientEmail;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientName;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientNote;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use Illuminate\Validation\ValidationException;

final readonly class UpdateClientUseCase
{
    public function __construct(
        private ClientRepositoryInterface $clients,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdateClientInput $input): ClientResponse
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

        $phone = null;

        if ($input->hasPhone && !is_null($input->phone)) {
            $phone = ClientPhone::fromString($input->phone);

            if ($this->clients->existsByPhone($client->getShopId(), $phone, $clientId)) {
                throw ValidationException::withMessages(['phone' => __('clients.phone_taken')]);
            }
        }

        $email = null;

        if ($input->hasEmail && !is_null($input->email)) {
            $email = ClientEmail::fromString($input->email);

            if ($this->clients->existsByEmail($client->getShopId(), $email, $clientId)) {
                throw ValidationException::withMessages(['email' => __('clients.email_taken')]);
            }
        }

        $client = $this->transaction->execute(function () use ($input, $clientId, $phone, $email) {
            $client = $this->clients->lockForUpdate()->find($clientId);

            if (is_null($client)) {
                throw EntityNotFoundException::create('Client', $input->id);
            }

            $context = new ClientCrmContext($client);

            if ($input->hasName) {
                $context->rename(ClientName::fromOptionalString($input->name));
            }

            if ($input->hasPhone) {
                $context->changePhone(is_null($input->phone) ? null : $phone);
            }

            if ($input->hasEmail) {
                $context->changeEmail(is_null($input->email) ? null : $email);
            }

            if ($input->hasBirthDate) {
                $context->changeBirthDate(BirthDate::fromOptionalString($input->birthDate));
            }

            if ($input->hasNote) {
                $context->changeNote(ClientNote::fromOptionalString($input->note));
            }

            $context->recordUpdated();

            $this->clients->save($client);

            return $client;
        });

        $this->eventDispatcher->dispatchAll([$client]);

        return ClientResponse::fromEntity($client);
    }
}
