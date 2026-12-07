<?php

declare(strict_types=1);

namespace App\Domain\Promo\ValueObjects;

use App\Shared\ValueObjects\ValueObjectInteger;
use DomainException;

/**
 * The N in "every Nth item gets a discount". "3+1" is N=4 (every fourth item
 * free), "-50% on the second dish" is N=2.
 */
readonly class NthNumber extends ValueObjectInteger
{
    public function validate(int $value): void
    {
        if ($value < 2) {
            throw new DomainException('Кожен N-й товар: N має бути не меншим за 2.');
        }
    }
}
