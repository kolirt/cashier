<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Interfaces\Repositories\CrmUser\CrmUserRepositoryInterface;
use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Shared\Exceptions\PermissionDeniedException;
use App\Shared\ValueObjects\Ulid;

final readonly class PermissionChecker implements PermissionCheckerInterface
{
    public function __construct(
        private CrmUserRepositoryInterface $users,
        private CrmUserGrantRepositoryInterface $grants,
    ) {}

    public function can(
        CrmUserId $userId,
        PermissionSection $section,
        PermissionAction $action,
        ?Ulid $scopeShopId = null,
        ?Ulid $scopeRegionId = null,
    ): bool {
        $user = $this->users->find($userId);

        if (is_null($user)) {
            return false;
        }

        // Main admin bypasses every check.
        if ($user->getIsAdmin()->getValue()) {
            return true;
        }

        // Deactivated users lose all access.
        if (!$user->getIsActive()->getValue()) {
            return false;
        }

        foreach ($this->grants->findForUser($userId) as $grant) {
            if ($grant->covers($section, $action, $scopeShopId, $scopeRegionId)) {
                return true;
            }
        }

        return false;
    }

    public function ensure(
        CrmUserId $userId,
        PermissionSection $section,
        PermissionAction $action,
        ?Ulid $scopeShopId = null,
        ?Ulid $scopeRegionId = null,
    ): void {
        if ($this->can($userId, $section, $action, $scopeShopId, $scopeRegionId)) {
            return;
        }

        throw PermissionDeniedException::forSection(
            section: $section->getValue(),
            action: $action->getValue(),
            scope: $this->describeScope($scopeShopId, $scopeRegionId),
        );
    }

    public function allowedShopIds(
        CrmUserId $userId,
        PermissionSection $section,
        PermissionAction $action,
    ): ?array {
        return $this->allowedScopeIds($userId, $section, $action, ScopeType::Shop);
    }

    public function allowedRegionIds(
        CrmUserId $userId,
        PermissionSection $section,
        PermissionAction $action,
    ): ?array {
        return $this->allowedScopeIds($userId, $section, $action, ScopeType::Region);
    }

    /**
     * @return list<string>|null
     */
    private function allowedScopeIds(
        CrmUserId $userId,
        PermissionSection $section,
        PermissionAction $action,
        ScopeType $wanted,
    ): ?array {
        $user = $this->users->find($userId);

        if (is_null($user)) {
            return [];
        }

        if ($user->getIsAdmin()->getValue()) {
            return null;
        }

        if (!$user->getIsActive()->getValue()) {
            return [];
        }

        $ids = [];

        foreach ($this->grants->findForUser($userId) as $grant) {
            if ($grant->section !== $section || $grant->action !== $action) {
                continue;
            }

            if ($grant->scopeType === ScopeType::All) {
                return null;
            }

            if ($grant->scopeType === $wanted && !is_null($grant->scopeId)) {
                $id = $grant->scopeId->getValueAsString();

                if (!in_array($id, $ids, true)) {
                    $ids[] = $id;
                }
            }
        }

        return $ids;
    }

    private function describeScope(?Ulid $scopeShopId, ?Ulid $scopeRegionId): ?string
    {
        if (!is_null($scopeShopId)) {
            return 'shop:'.$scopeShopId->getValueAsString();
        }

        if (!is_null($scopeRegionId)) {
            return 'region:'.$scopeRegionId->getValueAsString();
        }

        return null;
    }
}
