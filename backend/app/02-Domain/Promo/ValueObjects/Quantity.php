<?php

declare(strict_types=1);

namespace App\Domain\Promo\ValueObjects;

use App\Shared\ValueObjects\ValueObjectInteger;
use DomainException;

/**
 * A positive item count (cart position quantity, discounted-units limit).
 */
readonly class Quantity extends ValueObjectInteger
{
    public function validate(int $value): void
    {
        if ($value < 1) {
            throw new DomainException('Кількість має бути не меншою за 1.');
        }
    }
}
