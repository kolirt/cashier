<?php

declare(strict_types=1);

namespace App\Shared\ValueObjects;

use DomainException;

abstract readonly class ValueObjectString
{
    public function __construct(protected string $value)
    {
        $this->validate($value);
    }

    public function validate(string $value): void
    {
        if (empty($value)) {
            throw new DomainException('Value cannot be empty.');
        }
    }

    public static function fromOptionalString(?string $value): ?static
    {
        if (is_null($value)) {
            return null;
        }

        return static::fromString($value);
    }

    public static function fromString(string $value): static
    {
        return new static($value);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
