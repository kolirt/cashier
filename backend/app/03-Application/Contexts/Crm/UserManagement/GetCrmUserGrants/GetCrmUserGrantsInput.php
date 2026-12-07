<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\GetCrmUserGrants;

final readonly class GetCrmUserGrantsInput
{
    public function __construct(
        public string $actingUserId,
        public string $userId,
    ) {}
}
