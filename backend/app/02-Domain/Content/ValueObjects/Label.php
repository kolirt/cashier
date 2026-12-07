<?php

declare(strict_types=1);

namespace App\Domain\Content\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * A CRM-facing label (block title, description, array item title). Editor
 * chrome, not client content — hence a plain string, not translatable.
 */
readonly class Label extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Підпис не може перевищувати 255 символів.');
        }
    }
}
