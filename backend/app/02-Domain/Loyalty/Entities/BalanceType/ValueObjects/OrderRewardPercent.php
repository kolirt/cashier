<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\BalanceType\ValueObjects;

use App\Shared\ValueObjects\ValueObjectInteger;
use DomainException;

/**
 * The share of an order total accrued to this balance, expressed as a whole
 * percent 0..100 — matching the integer-percent convention used by Promotion.
 */
final readonly class OrderRewardPercent extends ValueObjectInteger
{
    public function validate(int $value): void
    {
        if ($value < 0 || $value > 100) {
            throw new DomainException('Відсоток нарахування має бути в межах 0..100.');
        }
    }
}
