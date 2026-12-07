<?php

declare(strict_types=1);

namespace App\Domain\Clients\Entities\Client\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

final readonly class ClientName extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 255) {
            throw new DomainException('Ім’я клієнта не може перевищувати 255 символів.');
        }
    }
}
