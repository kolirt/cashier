<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\PermissionDeniedException;
use App\Shared\ValueObjects\Ulid;

/**
 * Authorization port. Use cases call `ensure()` as their first step; the
 * implementation short-circuits for the main admin (is_admin) and otherwise
 * matches the user's grants against the requested section/action and scope.
 */
interface PermissionCheckerInterface
{
    public function can(
        CrmUserId $userId,
        PermissionSection $section,
        PermissionAction $action,
        ?Ulid $scopeShopId = null,
        ?Ulid $scopeRegionId = null,
    ): bool;

    /**
     * @throws PermissionDeniedException
     */
    public function ensure(
        CrmUserId $userId,
        PermissionSection $section,
        PermissionAction $action,
        ?Ulid $scopeShopId = null,
        ?Ulid $scopeRegionId = null,
    ): void;

    /**
     * The shop ids the user may access for the given section/action, used to
     * scope-filter list endpoints. Returns `null` when the user is unrestricted
     * (main admin, or a matching grant with the `all` scope); otherwise the
     * list of shop ULID strings drawn from the user's shop-scoped grants (may
     * be empty when the user has no such access).
     *
     * @return list<string>|null
     */
    public function allowedShopIds(
        CrmUserId $userId,
        PermissionSection $section,
        PermissionAction $action,
    ): ?array;

    /**
     * The region ids the user may access for the given section/action. Returns
     * `null` when unrestricted (admin or an `all` grant); otherwise the list of
     * region ULID strings from the user's region-scoped grants.
     *
     * @return list<string>|null
     */
    public function allowedRegionIds(
        CrmUserId $userId,
        PermissionSection $section,
        PermissionAction $action,
    ): ?array;
}
