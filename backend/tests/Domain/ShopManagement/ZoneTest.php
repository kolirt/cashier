<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Zone\Contexts\ZoneCrmContext;
use App\Domain\ShopManagement\Entities\Zone\Events\ZoneWasCreated;
use App\Domain\ShopManagement\Entities\Zone\Events\ZoneWasDeleted;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneColor;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneName;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZonePaths;
use App\Domain\ShopManagement\Entities\Zone\Zone;
use App\Domain\ShopManagement\ValueObjects\IsActive;

function makeZonePaths(): ZonePaths
{
    return ZonePaths::fromArray([
        [
            ['lat' => 50.45, 'lng' => 30.52],
            ['lat' => 50.46, 'lng' => 30.53],
            ['lat' => 50.44, 'lng' => 30.54],
        ],
    ]);
}

function makeZone(): Zone
{
    return Zone::create(
        kitchenId: KitchenId::generate(),
        name: ZoneName::fromString('Центр міста'),
        color: ZoneColor::fromString('#ff8800'),
        paths: makeZonePaths(),
        deliveryPrice: Cents::fromInt(5000),
        minOrderAmount: Cents::fromInt(20000),
        freeDeliveryFrom: Cents::fromInt(50000),
        isActive: IsActive::fromBool(true),
    );
}

it('creates a zone with polygons and prices in cents', function () {
    $zone = makeZone();

    expect($zone->isCreated())->toBeTrue()
        ->and($zone->getName()->getValue())->toBe('Центр міста')
        ->and($zone->getPaths()->toArray())->toHaveCount(1)
        ->and($zone->getPaths()->toArray()[0])->toHaveCount(3)
        ->and($zone->getDeliveryPrice()->getValue())->toBe(5000)
        ->and($zone->getMinOrderAmount()->getValue())->toBe(20000)
        ->and($zone->getFreeDeliveryFrom()->getValue())->toBe(50000);
});

it('records a ZoneWasCreated event through the crm context', function () {
    $zone = ZoneCrmContext::create(
        kitchenId: KitchenId::generate(),
        name: ZoneName::fromString('Околиця'),
        color: null,
        paths: makeZonePaths(),
        deliveryPrice: Cents::fromInt(0),
        minOrderAmount: Cents::fromInt(0),
        freeDeliveryFrom: null,
        isActive: IsActive::fromBool(true),
    )->getZone();

    expect($zone->releaseEvents()[0])->toBeInstanceOf(ZoneWasCreated::class);
});

it('records a ZoneWasDeleted event carrying the id', function () {
    $zone = makeZone();

    (new ZoneCrmContext($zone))->recordDeleted();

    $events = $zone->releaseEvents();

    expect($events[0])->toBeInstanceOf(ZoneWasDeleted::class)
        ->and($events[0]->zoneId->equals($zone->getId()))->toBeTrue();
});

it('redraws the zone polygons and marks paths dirty', function () {
    $zone = makeZone();
    $zone->markAsPersisted();

    (new ZoneCrmContext($zone))->redraw(ZonePaths::fromArray([
        [
            ['lat' => 49.84, 'lng' => 24.03],
            ['lat' => 49.85, 'lng' => 24.04],
            ['lat' => 49.83, 'lng' => 24.05],
            ['lat' => 49.82, 'lng' => 24.02],
        ],
    ]));

    expect($zone->isPropertyDirty('paths'))->toBeTrue()
        ->and($zone->getPaths()->toArray()[0])->toHaveCount(4);
});

it('rejects a polygon with fewer than three points', function () {
    ZonePaths::fromArray([
        [
            ['lat' => 50.45, 'lng' => 30.52],
            ['lat' => 50.46, 'lng' => 30.53],
        ],
    ]);
})->throws(DomainException::class);

it('rejects a polygon point with out-of-range coordinates', function () {
    ZonePaths::fromArray([
        [
            ['lat' => 95.0, 'lng' => 30.52],
            ['lat' => 50.46, 'lng' => 30.53],
            ['lat' => 50.44, 'lng' => 30.54],
        ],
    ]);
})->throws(DomainException::class);

it('rejects a negative money amount', function () {
    Cents::fromInt(-1);
})->throws(DomainException::class);

it('rejects a free-delivery threshold below the minimum order amount', function () {
    Zone::create(
        kitchenId: KitchenId::generate(),
        name: ZoneName::fromString('Зона'),
        color: null,
        paths: makeZonePaths(),
        deliveryPrice: Cents::fromInt(5000),
        minOrderAmount: Cents::fromInt(20000),
        freeDeliveryFrom: Cents::fromInt(10000),
        isActive: IsActive::fromBool(true),
    );
})->throws(DomainException::class);

it('creates a zone with a hex polygon colour', function () {
    $zone = makeZone();

    expect($zone->getColor())->toBeInstanceOf(ZoneColor::class)
        ->and($zone->getColor()->getValue())->toBe('#ff8800');
});

it('allows a null colour by default', function () {
    $zone = ZoneCrmContext::create(
        kitchenId: KitchenId::generate(),
        name: ZoneName::fromString('Без кольору'),
        color: null,
        paths: makeZonePaths(),
        deliveryPrice: Cents::fromInt(0),
        minOrderAmount: Cents::fromInt(0),
        freeDeliveryFrom: null,
        isActive: IsActive::fromBool(true),
    )->getZone();

    expect($zone->getColor())->toBeNull();
});

it('recolours the zone and marks color dirty', function () {
    $zone = makeZone();
    $zone->markAsPersisted();

    (new ZoneCrmContext($zone))->recolor(ZoneColor::fromString('#00aaff'));

    expect($zone->isPropertyDirty('color'))->toBeTrue()
        ->and($zone->getColor()->getValue())->toBe('#00aaff');
});

it('rejects a colour that is not a #RRGGBB hex', function () {
    ZoneColor::fromString('red');
})->throws(DomainException::class);

it('rejects a shorthand hex colour', function () {
    ZoneColor::fromString('#fff');
})->throws(DomainException::class);
