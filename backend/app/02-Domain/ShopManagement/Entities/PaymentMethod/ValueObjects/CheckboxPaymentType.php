<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

readonly class CheckboxPaymentType extends ValueObjectString
{
    public function validate(string $value): void
    {
        if (empty($value)) {
            throw new DomainException('Тип оплати для фіскалізації не може бути порожнім.');
        }

        if (mb_strlen($value) > 50) {
            throw new DomainException('Тип оплати для фіскалізації занадто довгий.');
        }
    }
}
