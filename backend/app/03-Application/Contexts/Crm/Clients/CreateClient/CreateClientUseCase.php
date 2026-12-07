<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\CreateClient;

use App\Application\Contexts\Crm\Clients\Shared\ClientResponse;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Clients\Entities\Client\Contexts\ClientCrmContext;
use App\Domain\Clients\Entities\Client\ValueObjects\BirthDate;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientEmail;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientName;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientNote;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use Illuminate\Validation\ValidationException;

final readonly class CreateClientUseCase
{
    public function __construct(
        private ClientRepositoryInterface $clients,
        private ShopRepositoryInterface $shops,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateClientInput $input): ClientResponse
    {
        $shopId = ShopId::fromString($input->shopId);

        $shop = $this->shops->find($shopId);

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $input->shopId);
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Clients,
            PermissionAction::Create,
            scopeShopId: $shopId,
        );

        $phone = ClientPhone::fromOptionalString($input->phone);
        $email = ClientEmail::fromOptionalString($input->email);

        if (!is_null($phone) && $this->clients->existsByPhone($shopId, $phone)) {
            throw ValidationException::withMessages(['phone' => __('clients.phone_taken')]);
        }

        if (!is_null($email) && $this->clients->existsByEmail($shopId, $email)) {
            throw ValidationException::withMessages(['email' => __('clients.email_taken')]);
        }

        $client = $this->transaction->execute(function () use ($input, $shopId, $phone, $email) {
            $client = ClientCrmContext::create(
                shopId: $shopId,
                name: ClientName::fromOptionalString($input->name),
                phone: $phone,
                email: $email,
                birthDate: BirthDate::fromOptionalString($input->birthDate),
                note: ClientNote::fromOptionalString($input->note),
                isActive: IsActive::fromBool($input->isActive),
            )->getClient();

            $this->clients->save($client);

            return $client;
        });

        $this->eventDispatcher->dispatchAll([$client]);

        return ClientResponse::fromEntity($client);
    }
}
