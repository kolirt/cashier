<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Controllers;

use App\Application\Contexts\Crm\Auth\GetCurrentUser\GetCurrentUserUseCase;
use App\Application\Contexts\Crm\Auth\Login\LoginUseCase;
use App\Application\Contexts\Crm\Auth\Logout\LogoutUseCase;
use App\Infrastructure\Presentation\Crm\Http\Requests\Auth\LoginRequest;

final readonly class AuthController
{
    public function login(
        LoginRequest $request,
        LoginUseCase $useCase,
    ) {
        $response = $useCase->execute($request->toInput());

        return api()
            ->success()
            ->setDescription('Successfully logged in')
            ->setData($response->toArray())
            ->render();
    }

    public function me(
        GetCurrentUserUseCase $useCase,
    ) {
        $response = $useCase->execute();

        return api()
            ->success()
            ->setData($response->toArray())
            ->render();
    }

    public function logout(
        LogoutUseCase $useCase,
    ) {
        $useCase->execute();

        return api()
            ->success(201)
            ->setDescription('Successfully logged out')
            ->render();
    }
}
