<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\GetCrmUser;

use App\Application\Contexts\Crm\UserManagement\Shared\CrmUserResponse;
use App\Application\Interfaces\Repositories\CrmUser\CrmUserRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetCrmUserUseCase
{
    public function __construct(
        private CrmUserRepositoryInterface $users,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetCrmUserInput $input): CrmUserResponse
    {
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Users,
            PermissionAction::View,
        );

        $user = $this->users->find(CrmUserId::fromString($input->id));

        if (is_null($user)) {
            throw EntityNotFoundException::create('CrmUser', $input->id);
        }

        return CrmUserResponse::fromEntity($user);
    }
}
