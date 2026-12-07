<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Auth\Logout;

use App\Application\Interfaces\Services\AuthServiceInterface;

final readonly class LogoutUseCase
{
    public function __construct(
        private AuthServiceInterface $authService,
    ) {}

    public function execute(): void
    {
        $this->authService->logout();
    }
}
