<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\DeleteCrmUser;

final readonly class DeleteCrmUserInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
