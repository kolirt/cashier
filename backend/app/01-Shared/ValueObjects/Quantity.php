<?php

declare(strict_types=1);

namespace App\Shared\ValueObjects;

use DomainException;

final readonly class Quantity extends ValueObjectInteger
{
    public static function fromQuantity(Quantity $quantity): self
    {
        return new self($quantity->getValue());
    }

    public function validate(int $value): void
    {
        parent::validate($value);

        if ($this->value < 1) {
            throw new DomainException('Quantity must be at least 1.');
        }
    }
}
