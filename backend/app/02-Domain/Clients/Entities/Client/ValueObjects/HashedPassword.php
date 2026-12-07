<?php

declare(strict_types=1);

namespace App\Domain\Clients\Entities\Client\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;

/**
 * Already-hashed client password. Hashing is a framework concern performed by
 * `PasswordHasherInterface` in the application layer — the domain never sees
 * the plaintext.
 */
final readonly class HashedPassword extends ValueObjectString {}
