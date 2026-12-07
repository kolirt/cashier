<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\UpdateCrmUserGrants;

final readonly class UpdateCrmUserGrantsInput
{
    /**
     * @param  list<GrantSpecInput>  $grants
     */
    public function __construct(
        public string $actingUserId,
        public string $userId,
        public array $grants,
    ) {}
}
