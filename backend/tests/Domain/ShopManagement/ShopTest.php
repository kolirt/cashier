<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\Shop\Contexts\ShopCrmContext;
use App\Domain\ShopManagement\Entities\Shop\Enums\ClientAuthMethod;
use App\Domain\ShopManagement\Entities\Shop\Enums\ShopType;
use App\Domain\ShopManagement\Entities\Shop\Events\ShopWasCreated;
use App\Domain\ShopManagement\Entities\Shop\Events\ShopWasUpdated;
use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopAuthMethods;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopLanguages;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopName;
use App\Domain\ShopManagement\ValueObjects\IsActive;

function makeShop(array $languages = ['uk', 'en'], array $auth = ['phone_otp']): Shop
{
    return Shop::create(
        name: ShopName::fromString('Pizza Web'),
        type: ShopType::Web,
        domain: ShopDomain::fromString('pizza.example.com'),
        languages: ShopLanguages::fromArray($languages),
        authMethods: ShopAuthMethods::fromArray($auth),
        isActive: IsActive::fromBool(true),
    );
}

it('creates a shop marked created and dirty with a default language', function () {
    $shop = makeShop();

    expect($shop->isCreated())->toBeTrue()
        ->and($shop->isDirty())->toBeTrue()
        ->and($shop->getLanguages()->default())->toBe('uk')
        ->and($shop->getDomain()->apiDomain())->toBe('api.pizza.example.com')
        ->and($shop->getType())->toBe(ShopType::Web);
});

it('records a ShopWasCreated event through the crm context', function () {
    $shop = ShopCrmContext::create(
        name: ShopName::fromString('Pizza Web'),
        type: ShopType::Web,
        domain: ShopDomain::fromString('pizza.example.com'),
        languages: ShopLanguages::fromArray(['uk']),
        authMethods: ShopAuthMethods::fromArray([]),
        isActive: IsActive::fromBool(true),
    )->getShop();

    $events = $shop->releaseEvents();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(ShopWasCreated::class);
});

it('tracks dirty properties on mutation and records an update event', function () {
    $shop = makeShop();
    $shop->markAsPersisted();

    (new ShopCrmContext($shop))
        ->rename(ShopName::fromString('Pizza Renamed'))
        ->changeAuthMethods(ShopAuthMethods::fromArray(['email_password', 'google']))
        ->recordUpdated();

    expect($shop->isPropertyDirty('name'))->toBeTrue()
        ->and($shop->isPropertyDirty('authMethods'))->toBeTrue()
        ->and($shop->getAuthMethods()->contains(ClientAuthMethod::Google))->toBeTrue()
        ->and($shop->releaseEvents()[0])->toBeInstanceOf(ShopWasUpdated::class);
});

it('rejects an empty language list', function () {
    ShopLanguages::fromArray([]);
})->throws(DomainException::class);

it('rejects an invalid domain format', function () {
    ShopDomain::fromString('not a domain');
})->throws(DomainException::class);

it('deduplicates languages and auth methods', function () {
    $shop = makeShop(['uk', 'uk', 'en'], ['phone_otp', 'phone_otp']);

    expect($shop->getLanguages()->toArray())->toBe(['uk', 'en'])
        ->and($shop->getAuthMethods()->toArray())->toBe(['phone_otp']);
});
