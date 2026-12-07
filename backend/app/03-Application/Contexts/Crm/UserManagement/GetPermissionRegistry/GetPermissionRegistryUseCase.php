<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\UserManagement\GetPermissionRegistry;

use App\Application\Contexts\Crm\UserManagement\GetPermissionRegistry\Response\PermissionRegistryResponse;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;

final readonly class GetPermissionRegistryUseCase
{
    public function __construct(
        private PermissionCheckerInterface $permissions,
    ) {}

    public function execute(GetPermissionRegistryInput $input): PermissionRegistryResponse
    {
        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Users,
            PermissionAction::View,
        );

        return PermissionRegistryResponse::build();
    }
}
