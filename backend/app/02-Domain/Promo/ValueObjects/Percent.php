<?php

declare(strict_types=1);

namespace App\Domain\Promo\ValueObjects;

use App\Shared\ValueObjects\ValueObjectInteger;
use DomainException;

/**
 * A discount percentage, 1..100.
 */
readonly class Percent extends ValueObjectInteger
{
    public function validate(int $value): void
    {
        if ($value < 1 || $value > 100) {
            throw new DomainException('Відсоток знижки має бути в межах від 1 до 100.');
        }
    }
}
