<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Permissions;

enum PermissionAction: string
{
    case View = 'view';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Use = 'use';

    public function getValue(): string
    {
        return $this->value;
    }
}
