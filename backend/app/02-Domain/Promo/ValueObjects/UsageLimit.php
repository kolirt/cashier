<?php

declare(strict_types=1);

namespace App\Domain\Promo\ValueObjects;

use App\Shared\ValueObjects\ValueObjectInteger;
use DomainException;

readonly class UsageLimit extends ValueObjectInteger
{
    public function validate(int $value): void
    {
        if ($value < 1) {
            throw new DomainException('Ліміт використань має бути не меншим за 1.');
        }
    }
}
