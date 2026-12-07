<?php

declare(strict_types=1);

namespace App\Domain\Ordering\ValueObjects;

use App\Shared\ValueObjects\ValueObjectInteger;
use DomainException;

/**
 * A monetary amount in cents (kopiykas) on an order. Non-negative.
 */
readonly class Cents extends ValueObjectInteger
{
    public function validate(int $value): void
    {
        if ($value < 0) {
            throw new DomainException('Сума замовлення не може бути від’ємною.');
        }
    }
}
