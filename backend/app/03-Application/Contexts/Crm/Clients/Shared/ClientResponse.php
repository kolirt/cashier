<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\Shared;

use App\Domain\Clients\Entities\Client\Client;
use App\Shared\DTOs\DtoResponse;

final readonly class ClientResponse extends DtoResponse
{
    public function __construct(
        public string $id,
        public string $shopId,
        public ?string $name,
        public ?string $phone,
        public ?string $email,
        public ?string $birthDate,
        public ?string $note,
        public bool $isActive,
        public bool $phoneVerified,
        public bool $emailVerified,
        public bool $googleLinked,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Client $client): self
    {
        return new self(
            id: $client->getId()->getValueAsString(),
            shopId: $client->getShopId()->getValueAsString(),
            name: $client->getName()?->getValue(),
            phone: $client->getPhone()?->getValue(),
            email: $client->getEmail()?->getValue(),
            birthDate: $client->getBirthDate()?->format('Y-m-d'),
            note: $client->getNote()?->getValue(),
            isActive: $client->getIsActive()->getValue(),
            phoneVerified: $client->isPhoneVerified(),
            emailVerified: $client->isEmailVerified(),
            googleLinked: !is_null($client->getGoogleId()),
            createdAt: $client->getCreatedAt()->format('c'),
            updatedAt: $client->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'shop_id' => $this->shopId,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'birth_date' => $this->birthDate,
            'note' => $this->note,
            'is_active' => $this->isActive,
            'phone_verified' => $this->phoneVerified,
            'email_verified' => $this->emailVerified,
            'google_linked' => $this->googleLinked,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
