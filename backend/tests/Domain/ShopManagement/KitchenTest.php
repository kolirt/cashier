<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\Kitchen\Contexts\KitchenCrmContext;
use App\Domain\ShopManagement\Entities\Kitchen\Events\KitchenWasCreated;
use App\Domain\ShopManagement\Entities\Kitchen\Events\KitchenWasDeleted;
use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\Address;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\Coordinates;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\FrontpadId;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenName;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;

function makeKitchen(): Kitchen
{
    return Kitchen::create(
        regionId: RegionId::generate(),
        name: KitchenName::fromString('Кухня на Хрещатику'),
        frontpadAffiliate: FrontpadId::fromInt(101),
        frontpadPoint: FrontpadId::fromInt(202),
        glovoStoreId: null,
        address: Address::fromString('вул. Хрещатик, 1'),
        coordinates: Coordinates::fromFloats(50.4501, 30.5234),
        isActive: IsActive::fromBool(true),
    );
}

it('creates a kitchen with an internal name under a region', function () {
    $kitchen = makeKitchen();

    expect($kitchen->isCreated())->toBeTrue()
        ->and($kitchen->getName()->getValue())->toBe('Кухня на Хрещатику')
        ->and($kitchen->getFrontpadAffiliate()->getValue())->toBe(101)
        ->and($kitchen->getFrontpadPoint()->getValue())->toBe(202)
        ->and($kitchen->getAddress()->getValue())->toBe('вул. Хрещатик, 1')
        ->and($kitchen->getCoordinates()->toArray())->toBe(['lat' => 50.4501, 'lon' => 30.5234]);
});

it('records a KitchenWasCreated event through the crm context', function () {
    $kitchen = KitchenCrmContext::create(
        regionId: RegionId::generate(),
        name: KitchenName::fromString('Кухня'),
        frontpadAffiliate: null,
        frontpadPoint: null,
        glovoStoreId: null,
        address: null,
        coordinates: null,
        isActive: IsActive::fromBool(true),
    )->getKitchen();

    expect($kitchen->releaseEvents()[0])->toBeInstanceOf(KitchenWasCreated::class);
});

it('records a KitchenWasDeleted event carrying the id', function () {
    $kitchen = makeKitchen();

    (new KitchenCrmContext($kitchen))->recordDeleted();

    $events = $kitchen->releaseEvents();

    expect($events[0])->toBeInstanceOf(KitchenWasDeleted::class)
        ->and($events[0]->kitchenId->equals($kitchen->getId()))->toBeTrue();
});

it('rejects an empty kitchen name', function () {
    Kitchen::create(
        regionId: RegionId::generate(),
        name: KitchenName::fromString(''),
        frontpadAffiliate: null,
        frontpadPoint: null,
        glovoStoreId: null,
        address: null,
        coordinates: null,
        isActive: IsActive::fromBool(true),
    );
})->throws(DomainException::class);

it('rejects a latitude outside the allowed range', function () {
    Coordinates::fromFloats(95.0, 30.5234);
})->throws(DomainException::class);

it('rejects a longitude outside the allowed range', function () {
    Coordinates::fromFloats(50.4501, 200.0);
})->throws(DomainException::class);
