<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\CreateCrmUser;

final readonly class CreateCrmUserInput
{
    public function __construct(
        public string $actingUserId,
        public string $name,
        public string $email,
        public string $password,
        public bool $isActive,
        public ?string $softphoneLogin = null,
    ) {}
}
