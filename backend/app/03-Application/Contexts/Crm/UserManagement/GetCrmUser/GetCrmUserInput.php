<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\GetCrmUser;

final readonly class GetCrmUserInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
