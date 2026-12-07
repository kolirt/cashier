<?php

declare(strict_types=1);

namespace App\Domain\Clients\Entities\Client\ValueObjects;

use DateTimeImmutable;

/**
 * A client's date of birth (day precision). Stored as a `Y-m-d` date column.
 */
final readonly class BirthDate
{
    public function __construct(protected DateTimeImmutable $value) {}

    public static function fromString(string $value): self
    {
        return new self(new DateTimeImmutable($value));
    }

    public static function fromOptionalString(?string $value): ?self
    {
        return is_null($value) ? null : self::fromString($value);
    }

    public function getValue(): DateTimeImmutable
    {
        return $this->value;
    }

    public function format(string $format = 'Y-m-d'): string
    {
        return $this->value->format($format);
    }

    public function equals(self $other): bool
    {
        return $this->format() === $other->format();
    }
}
