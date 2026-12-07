<?php

declare(strict_types=1);

namespace App\Domain\Promo\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

/**
 * Promotions sharing a group key are summed into ONE competing discount
 * candidate (the Yakuza case: "3+1 pizza" + "5+1 rolls" compete as a whole).
 */
readonly class GroupKey extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Ключ групи акцій не може перевищувати 255 символів.');
        }
    }
}
