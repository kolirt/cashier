<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

use App\Application\Contexts\Crm\Auth\Shared\AuthUserResponse;

/**
 * Session auth on the active guard (set per route group by SetGuardMiddleware,
 * mirrors the arcbase AuthService contract).
 */
interface AuthServiceInterface
{
    public function attempt(string $email, string $password): bool;

    public function user(): ?AuthUserResponse;

    public function logout(): void;
}
