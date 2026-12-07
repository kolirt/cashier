<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\GetPermissionRegistry;

final readonly class GetPermissionRegistryInput
{
    public function __construct(
        public string $actingUserId,
    ) {}
}
