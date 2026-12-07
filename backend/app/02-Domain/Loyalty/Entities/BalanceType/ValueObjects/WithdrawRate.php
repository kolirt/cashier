<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\BalanceType\ValueObjects;

use App\Shared\ValueObjects\ValueObjectInteger;
use DomainException;

/**
 * How many bonus units are spent to cover one currency unit at checkout. At
 * least one.
 */
final readonly class WithdrawRate extends ValueObjectInteger
{
    public function validate(int $value): void
    {
        if ($value < 1) {
            throw new DomainException('Курс списання має бути не меншим за одиницю.');
        }
    }
}
