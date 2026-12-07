<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Entities\BalanceType\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

final readonly class BalanceTypeCode extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 64) {
            throw new DomainException('Код бонусної програми не може перевищувати 64 символи.');
        }
    }
}
