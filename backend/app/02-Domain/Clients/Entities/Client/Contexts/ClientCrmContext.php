<?php

declare(strict_types=1);

namespace App\Domain\Clients\Entities\Client\Contexts;

use App\Domain\Clients\Entities\Client\Client;
use App\Domain\Clients\Entities\Client\Events\ClientWasCreated;
use App\Domain\Clients\Entities\Client\Events\ClientWasDeleted;
use App\Domain\Clients\Entities\Client\Events\ClientWasUpdated;
use App\Domain\Clients\Entities\Client\ValueObjects\BirthDate;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientEmail;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientGoogleId;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientName;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientNote;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\Clients\Entities\Client\ValueObjects\HashedPassword;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use DateTimeImmutable;

final readonly class ClientCrmContext
{
    public function __construct(
        private Client $client,
    ) {}

    /**
     * Back-office manual client creation. No password, no verification — the
     * operator just records a customer.
     */
    public static function create(
        ShopId $shopId,
        ?ClientName $name,
        ?ClientPhone $phone,
        ?ClientEmail $email,
        ?BirthDate $birthDate,
        ?ClientNote $note,
        IsActive $isActive,
    ): self {
        $client = Client::create(
            shopId: $shopId,
            name: $name,
            phone: $phone,
            email: $email,
            passwordHash: null,
            birthDate: $birthDate,
            googleId: null,
            note: $note,
            isActive: $isActive,
        );

        $client->recordEvent(new ClientWasCreated($client));

        return new self($client);
    }

    public function rename(?ClientName $name): self
    {
        $this->client->changeName($name);

        return $this;
    }

    public function changePhone(?ClientPhone $phone): self
    {
        $this->client->changePhone($phone);

        return $this;
    }

    public function changeEmail(?ClientEmail $email): self
    {
        $this->client->changeEmail($email);

        return $this;
    }

    public function changeBirthDate(?BirthDate $birthDate): self
    {
        $this->client->changeBirthDate($birthDate);

        return $this;
    }

    public function changeNote(?ClientNote $note): self
    {
        $this->client->changeNote($note);

        return $this;
    }

    public function changePassword(?HashedPassword $passwordHash): self
    {
        $this->client->changePasswordHash($passwordHash);

        return $this;
    }

    public function linkGoogle(?ClientGoogleId $googleId): self
    {
        $this->client->changeGoogleId($googleId);

        return $this;
    }

    public function verifyPhone(DateTimeImmutable $moment): self
    {
        $this->client->changePhoneVerifiedAt($moment);

        return $this;
    }

    public function verifyEmail(DateTimeImmutable $moment): self
    {
        $this->client->changeEmailVerifiedAt($moment);

        return $this;
    }

    public function toggleActive(): self
    {
        $this->client->changeIsActive(
            IsActive::fromBool(!$this->client->getIsActive()->getValue()),
        );

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->client->guard();

        $this->client->recordEvent(new ClientWasUpdated($this->client));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->client->recordEvent(new ClientWasDeleted($this->client->getId()));

        return $this;
    }

    public function getClient(): Client
    {
        return $this->client;
    }
}
