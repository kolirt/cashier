<?php

declare(strict_types=1);

namespace App\Shared\ValueObjects;

use DomainException;

abstract readonly class ValueObjectInteger
{
    public function __construct(protected int $value)
    {
        $this->validate($value);
    }

    public function validate(int $value): void {}

    public static function optionalFromInt(mixed $value): ?static
    {
        if (is_null($value)) {
            return null;
        }

        return static::fromInt($value);
    }

    public static function fromInt(mixed $value): static
    {
        $normalized = is_bool($value) ? false : filter_var($value, FILTER_VALIDATE_INT);

        if ($normalized === false) {
            throw new DomainException(
                sprintf('Cannot coerce %s to int for %s.', gettype($value), static::class),
            );
        }

        return new static($normalized);
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function isEmpty(): bool
    {
        return $this->value === 0;
    }
}
