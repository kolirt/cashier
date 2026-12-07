<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\CreateClient;

final readonly class CreateClientInput
{
    public function __construct(
        public string $actingUserId,
        public string $shopId,
        public ?string $name,
        public ?string $phone,
        public ?string $email,
        public ?string $birthDate,
        public ?string $note,
        public bool $isActive,
    ) {}
}
