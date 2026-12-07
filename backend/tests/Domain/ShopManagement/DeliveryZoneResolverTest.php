<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneName;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZonePaths;
use App\Domain\ShopManagement\Entities\Zone\Zone;
use App\Domain\ShopManagement\Services\DeliveryZoneResolver;
use App\Domain\ShopManagement\ValueObjects\IsActive;

function makeDeliveryZone(int $deliveryPrice, int $minOrder, ?int $freeFrom): Zone
{
    return Zone::create(
        kitchenId: KitchenId::generate(),
        name: ZoneName::fromString('Zone'),
        color: null,
        paths: ZonePaths::fromArray([[
            ['lat' => 49.9, 'lng' => 29.9],
            ['lat' => 49.9, 'lng' => 30.1],
            ['lat' => 50.1, 'lng' => 30.1],
            ['lat' => 50.1, 'lng' => 29.9],
        ]]),
        deliveryPrice: Cents::fromInt($deliveryPrice),
        minOrderAmount: Cents::fromInt($minOrder),
        freeDeliveryFrom: is_null($freeFrom) ? null : Cents::fromInt($freeFrom),
        isActive: IsActive::fromBool(true),
    );
}

it('locates a point inside the zone polygon', function () {
    $resolver = new DeliveryZoneResolver;
    $zone = makeDeliveryZone(5000, 20000, 50000);

    expect($resolver->locate([$zone], 50.0, 30.0)?->getId()->getValueAsString())
        ->toBe($zone->getId()->getValueAsString());
});

it('returns null for a point outside every zone polygon', function () {
    $resolver = new DeliveryZoneResolver;

    expect($resolver->locate([makeDeliveryZone(5000, 20000, 50000)], 51.0, 31.0))->toBeNull();
});

it('flags a subtotal below the zone minimum', function () {
    $resolver = new DeliveryZoneResolver;
    $quote = $resolver->quote(makeDeliveryZone(5000, 20000, 50000), 10000);

    expect($quote->belowMin)->toBeTrue()
        ->and($quote->freeApplied)->toBeFalse()
        ->and($quote->price)->toBe(5000);
});

it('charges delivery above the minimum but below the free threshold', function () {
    $resolver = new DeliveryZoneResolver;
    $quote = $resolver->quote(makeDeliveryZone(5000, 20000, 50000), 30000);

    expect($quote->belowMin)->toBeFalse()
        ->and($quote->freeApplied)->toBeFalse()
        ->and($quote->price)->toBe(5000);
});

it('applies free delivery at or above the free threshold', function () {
    $resolver = new DeliveryZoneResolver;
    $quote = $resolver->quote(makeDeliveryZone(5000, 20000, 50000), 60000);

    expect($quote->freeApplied)->toBeTrue()
        ->and($quote->price)->toBe(0)
        ->and($quote->belowMin)->toBeFalse();
});
