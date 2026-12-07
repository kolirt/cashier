<?php

declare(strict_types=1);

use App\Domain\ShopManagement\Entities\DeliveryMethod\Contexts\DeliveryMethodCrmContext;
use App\Domain\ShopManagement\Entities\DeliveryMethod\DeliveryMethod;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Enums\DeliveryMethodType;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Events\DeliveryMethodWasCreated;
use App\Domain\ShopManagement\Entities\DeliveryMethod\Events\DeliveryMethodWasDeleted;
use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\ValueObjects\TranslatableString;

function makeDeliveryMethod(): DeliveryMethod
{
    return DeliveryMethod::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Кур’єр', 'en' => 'Courier']),
        type: DeliveryMethodType::Courier,
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(10),
    );
}

it('creates a delivery method with a translatable name and type under a region', function () {
    $deliveryMethod = makeDeliveryMethod();

    expect($deliveryMethod->isCreated())->toBeTrue()
        ->and($deliveryMethod->getName()->get('uk'))->toBe('Кур’єр')
        ->and($deliveryMethod->getType())->toBe(DeliveryMethodType::Courier)
        ->and($deliveryMethod->getSortOrder()->getValue())->toBe(10);
});

it('records a DeliveryMethodWasCreated event through the crm context', function () {
    $deliveryMethod = DeliveryMethodCrmContext::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Самовивіз']),
        type: DeliveryMethodType::Pickup,
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    )->getDeliveryMethod();

    expect($deliveryMethod->releaseEvents()[0])->toBeInstanceOf(DeliveryMethodWasCreated::class);
});

it('records a DeliveryMethodWasDeleted event carrying the id', function () {
    $deliveryMethod = makeDeliveryMethod();

    (new DeliveryMethodCrmContext($deliveryMethod))->recordDeleted();

    $events = $deliveryMethod->releaseEvents();

    expect($events[0])->toBeInstanceOf(DeliveryMethodWasDeleted::class)
        ->and($events[0]->deliveryMethodId->equals($deliveryMethod->getId()))->toBeTrue();
});

it('retypes a delivery method through the crm context', function () {
    $deliveryMethod = makeDeliveryMethod();
    $deliveryMethod->markAsPersisted();

    (new DeliveryMethodCrmContext($deliveryMethod))->retype(DeliveryMethodType::Pickup);

    expect($deliveryMethod->getType())->toBe(DeliveryMethodType::Pickup)
        ->and($deliveryMethod->isPropertyDirty('type'))->toBeTrue();
});

it('rejects an empty delivery method name', function () {
    DeliveryMethod::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray([]),
        type: DeliveryMethodType::Courier,
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );
})->throws(DomainException::class);
