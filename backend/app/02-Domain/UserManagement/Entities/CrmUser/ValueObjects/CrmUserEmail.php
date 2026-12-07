<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Entities\CrmUser\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

readonly class CrmUserEmail extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Email cannot exceed 255 characters.');
        }

        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Email is not a valid address.');
        }
    }
}
