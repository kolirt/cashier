<?php

declare(strict_types=1);

namespace App\Shared\ValueObjects;

use DomainException;

readonly class Image extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 2048) {
            throw new DomainException('Image URL cannot exceed 2048 characters.');
        }
    }
}
