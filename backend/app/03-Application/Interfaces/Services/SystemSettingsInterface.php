<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

/**
 * Port for the global system settings store (key/value). Secrets are stored
 * encrypted at rest; `get()` transparently returns the plaintext value.
 */
interface SystemSettingsInterface
{
    public function get(string $key, ?string $default = null): ?string;

    public function set(string $key, ?string $value, bool $encrypted = false): void;
}
