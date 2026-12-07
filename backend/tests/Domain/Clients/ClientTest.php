<?php

declare(strict_types=1);

use App\Domain\Clients\Entities\Client\Client;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientEmail;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientName;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\ValueObjects\IsActive;

function makeClient(?ClientPhone $phone = null, ?ClientEmail $email = null): Client
{
    return Client::create(
        shopId: ShopId::generate(),
        name: ClientName::fromString('Тарас'),
        phone: $phone,
        email: $email,
        passwordHash: null,
        birthDate: null,
        googleId: null,
        note: null,
        isActive: IsActive::fromBool(true),
    );
}

it('creates a client reachable by phone', function () {
    $client = makeClient(phone: ClientPhone::fromString('+380670000000'));

    expect($client->getPhone()->getValue())->toBe('+380670000000')
        ->and($client->isCreated())->toBeTrue()
        ->and($client->isPhoneVerified())->toBeFalse();
});

it('rejects a client without any identifier', function () {
    makeClient();
})->throws(DomainException::class);
