<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Clients\LoginClient;

use App\Application\Contexts\Crm\Clients\Shared\ClientResponse;
use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientMessage\ClientMessageRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\PasswordHasherInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Clients\Entities\Client\Client;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientEmail;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientGoogleId;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\ShopManagement\Entities\Shop\Enums\ClientAuthMethod;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Exceptions\EntityNotFoundException;
use DateTimeImmutable;
use DomainException;
use Illuminate\Validation\ValidationException;

/**
 * Storefront login. One of three branches by method — email + password,
 * phone OTP, or Google — each gated on the shop enabling that method. The
 * controller establishes the session on the `client` guard from the returned
 * client id.
 */
final readonly class LoginClientUseCase
{
    public function __construct(
        private ClientRepositoryInterface $clients,
        private ShopRepositoryInterface $shops,
        private ClientMessageRepositoryInterface $messages,
        private PasswordHasherInterface $hasher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(LoginClientInput $input): ClientResponse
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

        $client = match ($method) {
            ClientAuthMethod::EmailPassword => $this->loginViaEmailPassword($input, $shopId),
            ClientAuthMethod::PhoneOtp => $this->loginViaPhone($input, $shopId),
            ClientAuthMethod::Google => $this->loginViaGoogle($input, $shopId),
        };

        if (!$client->getIsActive()->getValue()) {
            throw new DomainException(__('clients.inactive'));
        }

        return ClientResponse::fromEntity($client);
    }

    private function loginViaEmailPassword(LoginClientInput $input, ShopId $shopId): Client
    {
        if (is_null($input->email) || is_null($input->password)) {
            throw ValidationException::withMessages(['email' => __('clients.email_password_required')]);
        }

        $client = $this->clients->findByEmail($shopId, ClientEmail::fromString($input->email));

        $hash = $client?->getPasswordHash()?->getValue();

        if (is_null($client) || is_null($hash) || !$this->hasher->verify($input->password, $hash)) {
            throw ValidationException::withMessages(['email' => __('clients.invalid_credentials')]);
        }

        return $client;
    }

    private function loginViaPhone(LoginClientInput $input, ShopId $shopId): Client
    {
        if (is_null($input->phone) || is_null($input->otp)) {
            throw ValidationException::withMessages(['phone' => __('clients.phone_otp_required')]);
        }

        $client = $this->clients->findByPhone($shopId, ClientPhone::fromString($input->phone));

        if (is_null($client)) {
            throw ValidationException::withMessages(['phone' => __('clients.invalid_credentials')]);
        }

        return $this->transaction->execute(function () use ($client, $input) {
            $now = new DateTimeImmutable;

            if (!$this->messages->consumeOtp($client->getId(), $input->otp, $now)) {
                throw ValidationException::withMessages(['otp' => __('clients.otp_invalid')]);
            }

            if (!$client->isPhoneVerified()) {
                $client->changePhoneVerifiedAt($now);
                $this->clients->save($client);
            }

            return $client;
        });
    }

    private function loginViaGoogle(LoginClientInput $input, ShopId $shopId): Client
    {
        if (is_null($input->googleId)) {
            throw ValidationException::withMessages(['google_id' => __('clients.google_required')]);
        }

        $client = $this->clients->findByGoogleId($shopId, ClientGoogleId::fromString($input->googleId));

        if (is_null($client)) {
            throw ValidationException::withMessages(['google_id' => __('clients.invalid_credentials')]);
        }

        return $client;
    }
}
