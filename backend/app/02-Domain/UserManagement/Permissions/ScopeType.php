<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Permissions;

enum ScopeType: string
{
    case All = 'all';
    case Shop = 'shop';
    case Region = 'region';

    public function getValue(): string
    {
        return $this->value;
    }
}
