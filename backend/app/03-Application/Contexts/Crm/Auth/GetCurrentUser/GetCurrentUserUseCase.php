<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Auth\GetCurrentUser;

use App\Application\Contexts\Crm\Auth\Shared\AuthUserResponse;
use App\Application\Interfaces\Services\AuthServiceInterface;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetCurrentUserUseCase
{
    public function __construct(
        private AuthServiceInterface $authService,
    ) {}

    public function execute(): AuthUserResponse
    {
        $user = $this->authService->user();

        if (is_null($user)) {
            throw EntityNotFoundException::createNotFound('User');
        }

        return $user;
    }
}
