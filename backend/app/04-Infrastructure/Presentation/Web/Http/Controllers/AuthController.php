<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Http\Controllers;

use App\Application\Contexts\Crm\Clients\Shared\ClientResponse;
use App\Application\Contexts\Web\Clients\LoginClient\LoginClientInput;
use App\Application\Contexts\Web\Clients\LoginClient\LoginClientUseCase;
use App\Application\Contexts\Web\Clients\RegisterClient\RegisterClientInput;
use App\Application\Contexts\Web\Clients\RegisterClient\RegisterClientUseCase;
use App\Application\Contexts\Web\Clients\RequestOtp\RequestOtpInput;
use App\Application\Contexts\Web\Clients\RequestOtp\RequestOtpUseCase;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final readonly class AuthController
{
    public function register(Request $request, RegisterClientUseCase $useCase)
    {
        $data = $request->validate([
            'method' => ['required', 'string'],
            'name' => ['nullable', 'string'],
            'phone' => ['nullable', 'string'],
            'email' => ['nullable', 'email'],
            'password' => ['nullable', 'string', 'min:6'],
            'google_id' => ['nullable', 'string'],
        ]);

        $response = $useCase->execute(new RegisterClientInput(
            shopId: $request->attributes->get('shopId'),
            method: $data['method'],
            name: $data['name'] ?? null,
            phone: $data['phone'] ?? null,
            email: $data['email'] ?? null,
            password: $data['password'] ?? null,
            googleId: $data['google_id'] ?? null,
        ));

        return api()->success(201)->setData($response->toArray())->render();
    }

    public function otp(Request $request, RequestOtpUseCase $useCase)
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
        ]);

        $response = $useCase->execute(new RequestOtpInput(
            shopId: $request->attributes->get('shopId'),
            phone: $data['phone'],
        ));

        return api()->success()->setData($response->toArray())->render();
    }

    public function login(Request $request, LoginClientUseCase $useCase)
    {
        $data = $request->validate([
            'method' => ['required', 'string'],
            'email' => ['nullable', 'email'],
            'password' => ['nullable', 'string'],
            'phone' => ['nullable', 'string'],
            'otp' => ['nullable', 'string'],
            'google_id' => ['nullable', 'string'],
        ]);

        $response = $useCase->execute(new LoginClientInput(
            shopId: $request->attributes->get('shopId'),
            method: $data['method'],
            email: $data['email'] ?? null,
            password: $data['password'] ?? null,
            phone: $data['phone'] ?? null,
            otp: $data['otp'] ?? null,
            googleId: $data['google_id'] ?? null,
        ));

        Auth::guard('client')->loginUsingId(Ulid::fromString($response->id)->getValueAsBinary());

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return api()->success()->setData($response->toArray())->render();
    }

    public function logout(Request $request)
    {
        Auth::guard('client')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return api()->success()->setDescription('Logged out')->render();
    }

    public function me(Request $request)
    {
        return api()
            ->success()
            ->setData(ClientResponse::fromEntity($request->user()->toEntity())->toArray())
            ->render();
    }
}
