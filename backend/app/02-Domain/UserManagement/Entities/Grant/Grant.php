<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Entities\Grant;

use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\ValueObjects\GrantId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Shared\ValueObjects\Ulid;
use DomainException;

/**
 * A single cell of the access matrix: one user granted one permission
 * (section + action) over one scope. Scope is either `all` (every shop /
 * region) or a single shop / region id. A user gets several rows to cover a
 * list of shops or regions. Grants are replaced wholesale, so this is modelled
 * as an immutable record rather than a mutable aggregate.
 */
final readonly class Grant
{
    public function __construct(
        public GrantId $id,
        public CrmUserId $userId,
        public PermissionSection $section,
        public PermissionAction $action,
        public ScopeType $scopeType,
        public ?Ulid $scopeId,
    ) {
        if ($scopeType === ScopeType::All && !is_null($scopeId)) {
            throw new DomainException('An "all" scope must not carry a scope id.');
        }

        if ($scopeType !== ScopeType::All && is_null($scopeId)) {
            throw new DomainException('A shop/region scope requires a scope id.');
        }
    }

    public static function create(
        CrmUserId $userId,
        PermissionSection $section,
        PermissionAction $action,
        ScopeType $scopeType,
        ?Ulid $scopeId,
    ): self {
        return new self(
            id: GrantId::generate(),
            userId: $userId,
            section: $section,
            action: $action,
            scopeType: $scopeType,
            scopeId: $scopeId,
        );
    }

    /**
     * Does this grant satisfy a permission check for the given section/action
     * within the requested scope? A `null` shop and region means a global
     * (unscoped) check, satisfied only by an `all` grant.
     */
    public function covers(
        PermissionSection $section,
        PermissionAction $action,
        ?Ulid $shopId,
        ?Ulid $regionId,
    ): bool {
        if ($this->section !== $section || $this->action !== $action) {
            return false;
        }

        return match ($this->scopeType) {
            ScopeType::All => true,
            ScopeType::Shop => !is_null($shopId)
                && !is_null($this->scopeId)
                && $this->scopeId->equals($shopId),
            ScopeType::Region => !is_null($regionId)
                && !is_null($this->scopeId)
                && $this->scopeId->equals($regionId),
        };
    }
}
