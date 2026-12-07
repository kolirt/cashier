<?php

declare(strict_types=1);

namespace App\Domain\UserManagement\Entities\CrmUser\ValueObjects;

use App\Shared\ValueObjects\ValueObjectString;

/**
 * Already-hashed password. Hashing is a framework concern performed by
 * `PasswordHasherInterface` in the application layer before the value reaches
 * the domain — the domain never sees the plaintext.
 */
readonly class HashedPassword extends ValueObjectString {}
