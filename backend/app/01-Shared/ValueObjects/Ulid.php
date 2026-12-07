<?php

declare(strict_types=1);

namespace App\Shared\ValueObjects;

use DomainException;
use Symfony\Component\Uid\Ulid as SymfonyUlid;

readonly class Ulid
{
    public function __construct(protected string $value)
    {
        $this->validate($value);
    }

    public function validate(string $value): void
    {
        if (strlen($value) !== 16) {
            throw new DomainException(
                sprintf('Invalid ULID binary: expected 16 bytes, got %d.', strlen($value)),
            );
        }
    }

    public static function generate(): static
    {
        $ulid = new SymfonyUlid;

        return new static($ulid->toBinary());
    }

    public static function fromOptional(?string $value): ?static
    {
        if (is_null($value)) {
            return null;
        }

        return self::from($value);
    }

    public static function from(string $value): static
    {
        if (strlen($value) === 16) {
            return self::fromBinary($value);
        }

        return self::fromString($value);
    }

    public static function fromBinary(string $value): static
    {
        return new static($value);
    }

    public static function fromString(string $value): static
    {
        $ulid = new SymfonyUlid($value);

        return new static($ulid->toBinary());
    }

    public static function fromOptionalBinary(?string $value): ?static
    {
        if (is_null($value)) {
            return null;
        }

        return new static($value);
    }

    public static function fromOptionalString(?string $value): ?static
    {
        if (is_null($value)) {
            return null;
        }

        return self::fromString($value);
    }

    public function getValueAsBinary(): string
    {
        return $this->value;
    }

    public function notEquals(Ulid $other): bool
    {
        return !$this->equals($other);
    }

    public function equals(Ulid $other): bool
    {
        return $this->getValueAsString() === $other->getValueAsString();
    }

    public function getValueAsString(): string
    {
        return SymfonyUlid::fromBinary($this->value)->toString();
    }

    public function __serialize(): array
    {
        return ['value' => $this->getValueAsString()];
    }

    public function __unserialize(array $data): void
    {
        $this->value = SymfonyUlid::fromString($data['value'])->toBinary();
    }
}
