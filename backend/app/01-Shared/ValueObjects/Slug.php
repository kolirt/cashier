<?php

declare(strict_types=1);

namespace App\Shared\ValueObjects;

use DomainException;

readonly class Slug extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Slug cannot be longer than 255 characters.');
        }

        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value)) {
            throw new DomainException('Invalid slug format. Only lowercase letters, numbers, and hyphens are allowed.');
        }
    }
}
