<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Interfaces\Services\PasswordHasherInterface;
use Illuminate\Contracts\Hashing\Hasher;

final readonly class PasswordHasher implements PasswordHasherInterface
{
    public function __construct(
        private Hasher $hasher,
    ) {}

    public function hash(string $plain): string
    {
        return $this->hasher->make($plain);
    }

    public function verify(string $plain, string $hash): bool
    {
        return $this->hasher->check($plain, $hash);
    }
}
