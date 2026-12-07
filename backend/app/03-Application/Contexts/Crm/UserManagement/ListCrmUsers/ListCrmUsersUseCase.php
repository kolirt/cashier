<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\ListCrmUsers;

use App\Application\Contexts\Crm\UserManagement\ListCrmUsers\Response\CrmUserListResponse;
use App\Application\Interfaces\Repositories\CrmUser\Criteria\CrmUserSearchCriteria;
use App\Application\Interfaces\Repositories\CrmUser\CrmUserRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;

final readonly class ListCrmUsersUseCase
{
    public function __construct(
        private CrmUserRepositoryInterface $users,
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(ListCrmUsersQuery $query): CrmUserListResponse
    {
        $this->permissions->ensure(
            CrmUserId::fromString($query->actingUserId),
            PermissionSection::Users,
            PermissionAction::View,
        );

        $result = $this->users
            ->withWhenCriteria(
                !is_null($query->search),
                fn () => new CrmUserSearchCriteria((string) $query->search),
            )
            ->paginate($query->page, $query->perPage);

        return CrmUserListResponse::fromResult($result);
    }
}
