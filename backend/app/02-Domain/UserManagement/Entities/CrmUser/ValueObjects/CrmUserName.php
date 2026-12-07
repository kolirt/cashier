<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Entities\CrmUser\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

readonly class CrmUserName extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Name cannot exceed 255 characters.');
        }
    }
}
