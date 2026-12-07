<?php

declare(strict_types=1);

namespace App\Domain\Promo\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * The operator-provided justification for a manual discount.
 */
readonly class Reason extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Причина знижки не може перевищувати 255 символів.');
        }
    }
}
