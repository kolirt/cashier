<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\Region\Contexts\RegionCrmContext;
use App\Domain\ShopManagement\Entities\Region\Events\RegionWasCreated;
use App\Domain\ShopManagement\Entities\Region\Events\RegionWasDeleted;
use App\Domain\ShopManagement\Entities\Region\Region;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\ValueObjects\TranslatableString;

function makeRegion(): Region
{
    return Region::create(
        shopId: ShopId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Центр', 'en' => 'Center']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(10),
    );
}

it('creates a region with a translatable name and sort order', function () {
    $region = makeRegion();

    expect($region->isCreated())->toBeTrue()
        ->and($region->getName()->get('uk'))->toBe('Центр')
        ->and($region->getSortOrder()->getValue())->toBe(10);
});

it('records a RegionWasCreated event through the crm context', function () {
    $region = RegionCrmContext::create(
        shopId: ShopId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Захід']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    )->getRegion();

    expect($region->releaseEvents()[0])->toBeInstanceOf(RegionWasCreated::class);
});

it('renames the region and marks the name dirty', function () {
    $region = makeRegion();
    $region->markAsPersisted();

    (new RegionCrmContext($region))->rename(TranslatableString::fromArray(['uk' => 'Схід']));

    expect($region->isPropertyDirty('name'))->toBeTrue()
        ->and($region->getName()->get('uk'))->toBe('Схід');
});

it('records a RegionWasDeleted event carrying the id', function () {
    $region = makeRegion();

    (new RegionCrmContext($region))->recordDeleted();

    $events = $region->releaseEvents();

    expect($events[0])->toBeInstanceOf(RegionWasDeleted::class)
        ->and($events[0]->regionId->equals($region->getId()))->toBeTrue();
});

it('rejects an empty region name', function () {
    Region::create(
        shopId: ShopId::generate(),
        name: TranslatableString::fromArray([]),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );
})->throws(DomainException::class);

it('rejects a negative sort order', function () {
    SortOrder::fromInt(-1);
})->throws(DomainException::class);
