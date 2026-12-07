<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Clients\RegisterClient;

use App\Application\Contexts\Crm\Clients\Shared\ClientResponse;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientMessage\ClientMessageRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PasswordHasherInterface;
use App\Application\Interfaces\Services\SmsSenderInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Clients\Entities\Client\Client;
use App\Domain\Clients\Entities\Client\Events\ClientWasCreated;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientEmail;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientGoogleId;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientName;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\Clients\Entities\Client\ValueObjects\HashedPassword;
use App\Domain\ShopManagement\Entities\Shop\Enums\ClientAuthMethod;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\Exceptions\EntityNotFoundException;
use DateTimeImmutable;
use DomainException;
use Illuminate\Validation\ValidationException;

/**
 * Storefront self-registration. One of three branches by method — phone OTP,
 * email + password, or Google — each gated on the shop enabling that method.
 * Wired to a public endpoint by the storefront (stage 10); exposed now as a
 * reusable service with full test coverage.
 */
final readonly class RegisterClientUseCase
{
    public function __construct(
        private ClientRepositoryInterface $clients,
        private ShopRepositoryInterface $shops,
        private ClientMessageRepositoryInterface $messages,
        private PasswordHasherInterface $hasher,
        private SmsSenderInterface $sms,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(RegisterClientInput $input): ClientResponse
    {
        $shopId = ShopId::fromString($input->shopId);

        $shop = $this->shops->find($shopId);

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $input->shopId);
        }

        $method = ClientAuthMethod::from($input->method);

        if (!$shop->getAuthMethods()->contains($method)) {
            throw new DomainException(__('clients.method_not_allowed'));
        }

        $client = $this->transaction->execute(
            fn () => match ($method) {
                ClientAuthMethod::PhoneOtp => $this->registerViaPhone($input, $shopId),
                ClientAuthMethod::EmailPassword => $this->registerViaEmailPassword($input, $shopId),
                ClientAuthMethod::Google => $this->registerViaGoogle($input, $shopId),
            },
        );

        $this->eventDispatcher->dispatchAll([$client]);

        return ClientResponse::fromEntity($client);
    }

    private function registerViaPhone(RegisterClientInput $input, ShopId $shopId): Client
    {
        if (is_null($input->phone)) {
            throw ValidationException::withMessages(['phone' => __('clients.phone_required')]);
        }

        $phone = ClientPhone::fromString($input->phone);

        if ($this->clients->existsByPhone($shopId, $phone)) {
            throw ValidationException::withMessages(['phone' => __('clients.phone_taken')]);
        }

        $client = Client::create(
            shopId: $shopId,
            name: ClientName::fromOptionalString($input->name),
            phone: $phone,
            email: null,
            passwordHash: null,
            birthDate: null,
            googleId: null,
            note: null,
            isActive: IsActive::fromBool(true),
        );

        $client->recordEvent(new ClientWasCreated($client));

        $this->clients->save($client);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = (new DateTimeImmutable)->modify('+5 minutes');
        $message = __('clients.otp_message', ['code' => $code]);

        $this->messages->createOtp($client->getId(), $message, $code, $expiresAt);
        $this->sms->send($input->phone, $message);

        return $client;
    }

    private function registerViaEmailPassword(RegisterClientInput $input, ShopId $shopId): Client
    {
        if (is_null($input->email) || is_null($input->password)) {
            throw ValidationException::withMessages(['email' => __('clients.email_password_required')]);
        }

        $email = ClientEmail::fromString($input->email);

        if ($this->clients->existsByEmail($shopId, $email)) {
            throw ValidationException::withMessages(['email' => __('clients.email_taken')]);
        }

        $client = Client::create(
            shopId: $shopId,
            name: ClientName::fromOptionalString($input->name),
            phone: null,
            email: $email,
            passwordHash: HashedPassword::fromString($this->hasher->hash($input->password)),
            birthDate: null,
            googleId: null,
            note: null,
            isActive: IsActive::fromBool(true),
        );

        $client->recordEvent(new ClientWasCreated($client));

        $this->clients->save($client);

        return $client;
    }

    private function registerViaGoogle(RegisterClientInput $input, ShopId $shopId): Client
    {
        if (is_null($input->googleId)) {
            throw ValidationException::withMessages(['google_id' => __('clients.google_required')]);
        }

        $googleId = ClientGoogleId::fromString($input->googleId);

        if ($this->clients->existsByGoogleId($shopId, $googleId)) {
            throw ValidationException::withMessages(['google_id' => __('clients.google_taken')]);
        }

        $client = Client::create(
            shopId: $shopId,
            name: ClientName::fromOptionalString($input->name),
            phone: null,
            email: ClientEmail::fromOptionalString($input->email),
            passwordHash: null,
            birthDate: null,
            googleId: $googleId,
            note: null,
            isActive: IsActive::fromBool(true),
            emailVerifiedAt: is_null($input->email) ? null : new DateTimeImmutable,
        );

        $client->recordEvent(new ClientWasCreated($client));

        $this->clients->save($client);

        return $client;
    }
}
