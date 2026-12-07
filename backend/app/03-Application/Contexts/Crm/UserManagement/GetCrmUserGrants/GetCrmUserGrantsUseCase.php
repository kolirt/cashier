<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\GetCrmUserGrants;

use App\Application\Contexts\Crm\UserManagement\Shared\CrmUserGrantsResponse;
use App\Application\Interfaces\Repositories\CrmUser\CrmUserRepositoryInterface;
use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetCrmUserGrantsUseCase
{
    public function __construct(
        private CrmUserRepositoryInterface $users,
        private CrmUserGrantRepositoryInterface $grants,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetCrmUserGrantsInput $input): CrmUserGrantsResponse
    {
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Users,
            PermissionAction::View,
        );

        $userId = CrmUserId::fromString($input->userId);

        if (is_null($this->users->find($userId))) {
            throw EntityNotFoundException::create('CrmUser', $input->userId);
        }

        return CrmUserGrantsResponse::fromGrants($this->grants->findForUser($userId));
    }
}
