<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Auth\Login;

use App\Application\Contexts\Crm\Auth\Shared\AuthUserResponse;
use App\Application\Interfaces\Services\AuthServiceInterface;
use Illuminate\Validation\ValidationException;

final readonly class LoginUseCase
{
    public function __construct(
        private AuthServiceInterface $authService,
    ) {}

    public function execute(LoginInput $input): AuthUserResponse
    {
        if (!$this->authService->attempt($input->email, $input->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        return $this->authService->user();
    }
}
