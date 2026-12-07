<?php

declare(strict_types=1);

namespace App\Shared\ValueObjects;

use DomainException;

abstract readonly class ValueObjectBoolean
{
    public function __construct(protected bool $value)
    {
        $this->validate($value);
    }

    public function validate(bool $value): void {}

    public static function fromBool(mixed $value): static
    {
        $normalized = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if (is_null($normalized)) {
            throw new DomainException(
                sprintf('Cannot coerce %s to bool for %s.', gettype($value), static::class),
            );
        }

        return new static($normalized);
    }

    public static function fromOptionalBool(mixed $value): ?static
    {
        return is_null($value) ? null : static::fromBool($value);
    }

    public function getValue(): bool
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
