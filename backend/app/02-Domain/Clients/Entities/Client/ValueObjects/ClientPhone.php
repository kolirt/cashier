<?php

declare(strict_types=1);

namespace App\Domain\Clients\Entities\Client\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

final readonly class ClientPhone extends ValueObjectString
{
    public function validate(string $value): void
    {
        parent::validate($value);

        if (strlen($value) > 32) {
            throw new DomainException('Телефон клієнта не може перевищувати 32 символи.');
        }
    }
}
