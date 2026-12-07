<?php

declare(strict_types=1);

use App\Application\Contexts\Web\Clients\RegisterClient\RegisterClientInput;
use App\Application\Contexts\Web\Clients\RegisterClient\RegisterClientUseCase;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Domain\ShopManagement\Entities\Shop\Contexts\ShopCrmContext;
use App\Domain\ShopManagement\Entities\Shop\Enums\ShopType;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopAuthMethods;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopLanguages;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopName;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Infrastructure\Persistence\Eloquent\Models\ClientMessageModel;

function registerTestShop(array $authMethods, string $domain = 'register.example.com'): string
{
    $shop = ShopCrmContext::create(
        name: ShopName::fromString('Register Shop'),
        type: ShopType::Web,
        domain: ShopDomain::fromString($domain),
        languages: ShopLanguages::fromArray(['uk']),
        authMethods: ShopAuthMethods::fromArray($authMethods),
        isActive: IsActive::fromBool(true),
    )->getShop();

    app(ShopRepositoryInterface::class)->save($shop);

    return $shop->getId()->getValueAsString();
}

it('registers a client via phone OTP and stores an OTP message', function () {
    $shopId = registerTestShop(['phone_otp']);

    $response = app(RegisterClientUseCase::class)->execute(new RegisterClientInput(
        shopId: $shopId,
        method: 'phone_otp',
        phone: '+380670000010',
    ));

    expect($response->phone)->toBe('+380670000010')
        ->and($response->phoneVerified)->toBeFalse();

    expect(ClientMessageModel::query()->where('is_otp', true)->count())->toBe(1);
});

it('registers a client via email and password', function () {
    $shopId = registerTestShop(['email_password']);

    $response = app(RegisterClientUseCase::class)->execute(new RegisterClientInput(
        shopId: $shopId,
        method: 'email_password',
        email: 'client@example.com',
        password: 'secret123',
    ));

    expect($response->email)->toBe('client@example.com');
});

it('registers a client via Google', function () {
    $shopId = registerTestShop(['google']);

    $response = app(RegisterClientUseCase::class)->execute(new RegisterClientInput(
        shopId: $shopId,
        method: 'google',
        email: 'g@example.com',
        googleId: 'google-uid-123',
    ));

    expect($response->googleLinked)->toBeTrue();
});

it('rejects registration with a method the shop does not enable', function () {
    $shopId = registerTestShop(['email_password']);

    app(RegisterClientUseCase::class)->execute(new RegisterClientInput(
        shopId: $shopId,
        method: 'phone_otp',
        phone: '+380670000011',
    ));
})->throws(DomainException::class);
