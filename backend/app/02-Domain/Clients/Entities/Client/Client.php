<?php

declare(strict_types=1);

namespace App\Domain\Clients\Entities\Client;

use App\Domain\Clients\Entities\Client\Traits\ClientGuards;
use App\Domain\Clients\Entities\Client\ValueObjects\BirthDate;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientEmail;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientGoogleId;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientName;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientNote;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\Clients\Entities\Client\ValueObjects\HashedPassword;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

/**
 * A storefront customer of a single shop. Identified by phone, email and/or a
 * linked Google account; carries optional profile fields and verification
 * timestamps. Loyalty balances and personal certificates reference the client
 * by id.
 */
final class Client extends Entity
{
    use ClientGuards;

    public function __construct(
        protected ClientId $id,
        protected ShopId $shopId,
        protected ?ClientName $name,
        protected ?ClientPhone $phone,
        protected ?ClientEmail $email,
        protected ?HashedPassword $passwordHash,
        protected ?BirthDate $birthDate,
        protected ?ClientGoogleId $googleId,
        protected ?ClientNote $note,
        protected IsActive $isActive,
        protected ?DateTimeImmutable $phoneVerifiedAt,
        protected ?DateTimeImmutable $emailVerifiedAt,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        ShopId $shopId,
        ?ClientName $name,
        ?ClientPhone $phone,
        ?ClientEmail $email,
        ?HashedPassword $passwordHash,
        ?BirthDate $birthDate,
        ?ClientGoogleId $googleId,
        ?ClientNote $note,
        IsActive $isActive,
        ?DateTimeImmutable $phoneVerifiedAt = null,
        ?DateTimeImmutable $emailVerifiedAt = null,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: ClientId::generate(),
            shopId: $shopId,
            name: $name,
            phone: $phone,
            email: $email,
            passwordHash: $passwordHash,
            birthDate: $birthDate,
            googleId: $googleId,
            note: $note,
            isActive: $isActive,
            phoneVerifiedAt: $phoneVerifiedAt,
            emailVerifiedAt: $emailVerifiedAt,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    public function isPhoneVerified(): bool
    {
        return !is_null($this->phoneVerifiedAt);
    }

    public function isEmailVerified(): bool
    {
        return !is_null($this->emailVerifiedAt);
    }

    protected function changeable(): array
    {
        return [
            'name',
            'phone',
            'email',
            'passwordHash',
            'birthDate',
            'googleId',
            'note',
            'isActive',
            'phoneVerifiedAt',
            'emailVerifiedAt',
        ];
    }
}
