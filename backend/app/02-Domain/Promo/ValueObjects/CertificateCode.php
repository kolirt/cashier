<?php

declare(strict_types=1);

namespace App\Domain\Promo\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

readonly class CertificateCode extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 64) {
            throw new DomainException('Код сертифіката не може перевищувати 64 символи.');
        }
    }
}
