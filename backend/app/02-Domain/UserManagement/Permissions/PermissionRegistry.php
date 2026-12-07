<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Permissions;

/**
 * The source of truth for every permission in the system. Defined in code and
 * synced into the database by the `crm:sync-permissions` command.
 */
final class PermissionRegistry
{
    /**
     * @return list<Permission>
     */
    public static function all(): array
    {
        $permissions = [];

        foreach (PermissionSection::cases() as $section) {
            foreach ($section->actions() as $action) {
                $permissions[] = new Permission($section, $action);
            }
        }

        return $permissions;
    }

    /**
     * The registry grouped by section, for the UI reference endpoint.
     *
     * @return array<string, list<string>>
     */
    public static function grouped(): array
    {
        $grouped = [];

        foreach (PermissionSection::cases() as $section) {
            $grouped[$section->getValue()] = array_map(
                fn (PermissionAction $action) => $action->getValue(),
                $section->actions(),
            );
        }

        return $grouped;
    }
}
