<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Permissions;

/**
 * A single entry of the permission registry: a section paired with an action
 * (e.g. `catalog.view`). This is the canonical unit synced into the database.
 */
final readonly class Permission
{
    public function __construct(
        public PermissionSection $section,
        public PermissionAction $action,
    ) {}

    public function key(): string
    {
        return $this->section->getValue().'.'.$this->action->getValue();
    }
}
