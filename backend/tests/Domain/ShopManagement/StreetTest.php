<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\City\ValueObjects\CityId;
use App\Domain\ShopManagement\Entities\Street\Contexts\StreetCrmContext;
use App\Domain\ShopManagement\Entities\Street\Events\StreetWasCreated;
use App\Domain\ShopManagement\Entities\Street\Events\StreetWasDeleted;
use App\Domain\ShopManagement\Entities\Street\Street;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\ValueObjects\TranslatableString;

function makeStreet(): Street
{
    return Street::create(
        cityId: CityId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Хрещатик', 'en' => 'Khreshchatyk']),
        isActive: IsActive::fromBool(true),
    );
}

it('creates a street with a translatable name under a city', function () {
    $street = makeStreet();

    expect($street->isCreated())->toBeTrue()
        ->and($street->getName()->get('uk'))->toBe('Хрещатик');
});

it('records a StreetWasCreated event through the crm context', function () {
    $street = StreetCrmContext::create(
        cityId: CityId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Соборна']),
        isActive: IsActive::fromBool(true),
    )->getStreet();

    expect($street->releaseEvents()[0])->toBeInstanceOf(StreetWasCreated::class);
});

it('records a StreetWasDeleted event carrying the id', function () {
    $street = makeStreet();

    (new StreetCrmContext($street))->recordDeleted();

    $events = $street->releaseEvents();

    expect($events[0])->toBeInstanceOf(StreetWasDeleted::class)
        ->and($events[0]->streetId->equals($street->getId()))->toBeTrue();
});

it('rejects an empty street name', function () {
    Street::create(
        cityId: CityId::generate(),
        name: TranslatableString::fromArray([]),
        isActive: IsActive::fromBool(true),
    );
})->throws(DomainException::class);
