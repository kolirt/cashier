<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\City\City;
use App\Domain\ShopManagement\Entities\City\Contexts\CityCrmContext;
use App\Domain\ShopManagement\Entities\City\Events\CityWasCreated;
use App\Domain\ShopManagement\Entities\City\Events\CityWasDeleted;
use App\Domain\ShopManagement\Entities\City\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\ValueObjects\TranslatableString;

function makeCity(): City
{
    return City::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Київ', 'en' => 'Kyiv']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(10),
    );
}

it('creates a city with a translatable name under a region', function () {
    $city = makeCity();

    expect($city->isCreated())->toBeTrue()
        ->and($city->getName()->get('uk'))->toBe('Київ')
        ->and($city->getSortOrder()->getValue())->toBe(10);
});

it('records a CityWasCreated event through the crm context', function () {
    $city = CityCrmContext::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Львів']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    )->getCity();

    expect($city->releaseEvents()[0])->toBeInstanceOf(CityWasCreated::class);
});

it('records a CityWasDeleted event carrying the id', function () {
    $city = makeCity();

    (new CityCrmContext($city))->recordDeleted();

    $events = $city->releaseEvents();

    expect($events[0])->toBeInstanceOf(CityWasDeleted::class)
        ->and($events[0]->cityId->equals($city->getId()))->toBeTrue();
});

it('rejects an empty city name', function () {
    City::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray([]),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );
})->throws(DomainException::class);
