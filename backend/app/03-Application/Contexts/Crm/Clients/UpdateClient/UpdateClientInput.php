<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\UpdateClient;

final readonly class UpdateClientInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
        public bool $hasName,
        public ?string $name,
        public bool $hasPhone,
        public ?string $phone,
        public bool $hasEmail,
        public ?string $email,
        public bool $hasBirthDate,
        public ?string $birthDate,
        public bool $hasNote,
        public ?string $note,
    ) {}
}
