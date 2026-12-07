<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\UpdateCrmUser;

final readonly class UpdateCrmUserInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
        public string $name,
        public string $email,
        public ?string $password,
        public bool $softphoneLoginProvided = false,
        public ?string $softphoneLogin = null,
    ) {}
}
