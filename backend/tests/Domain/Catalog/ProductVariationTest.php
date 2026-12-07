<?php

declare(strict_types=1);

use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\Contexts\ProductVariationCrmContext;
use App\Domain\Catalog\Entities\ProductVariation\Events\ProductVariationWasCreated;
use App\Domain\Catalog\Entities\ProductVariation\Events\ProductVariationWasDeleted;
use App\Domain\Catalog\Entities\ProductVariation\ProductVariation;
use App\Domain\Catalog\ValueObjects\Cents;
use App\Domain\Catalog\ValueObjects\ExternalCodes;
use App\Domain\Catalog\ValueObjects\FrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\Quantity;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\Catalog\ValueObjects\Weight;

function makeProductVariation(): ProductVariation
{
    return ProductVariation::create(
        productId: ProductId::generate(),
        frontpadId: FrontpadId::fromInt(42),
        externalCodes: ExternalCodes::fromArray(['glovo' => '12345']),
        price: Cents::fromInt(9900),
        weight: Weight::fromInt(250),
        quantity: Quantity::fromInt(10),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(5),
    );
}

it('creates a product variation with price, weight, quantity, frontpad id and external codes', function () {
    $variation = makeProductVariation();

    expect($variation->isCreated())->toBeTrue()
        ->and($variation->getPrice()->getValue())->toBe(9900)
        ->and($variation->getWeight()->getValue())->toBe(250)
        ->and($variation->getQuantity()->getValue())->toBe(10)
        ->and($variation->getFrontpadId()->getValue())->toBe(42)
        ->and($variation->getExternalCodes()->toArray())->toBe(['glovo' => '12345'])
        ->and($variation->getSortOrder()->getValue())->toBe(5)
        ->and($variation->getIsActive()->getValue())->toBeTrue();
});

it('allows a null frontpad id, external codes, weight and quantity', function () {
    $variation = ProductVariation::create(
        productId: ProductId::generate(),
        frontpadId: null,
        externalCodes: null,
        price: Cents::fromInt(500),
        weight: null,
        quantity: null,
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );

    expect($variation->getFrontpadId())->toBeNull()
        ->and($variation->getExternalCodes())->toBeNull()
        ->and($variation->getWeight())->toBeNull()
        ->and($variation->getQuantity())->toBeNull()
        ->and($variation->getPrice()->getValue())->toBe(500);
});

it('records a ProductVariationWasCreated event through the crm context', function () {
    $variation = ProductVariationCrmContext::create(
        productId: ProductId::generate(),
        frontpadId: null,
        externalCodes: null,
        price: Cents::fromInt(100),
        weight: null,
        quantity: null,
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    )->getProductVariation();

    expect($variation->releaseEvents()[0])->toBeInstanceOf(ProductVariationWasCreated::class);
});

it('records a ProductVariationWasDeleted event carrying the id', function () {
    $variation = makeProductVariation();

    (new ProductVariationCrmContext($variation))->recordDeleted();

    $events = $variation->releaseEvents();

    expect($events[0])->toBeInstanceOf(ProductVariationWasDeleted::class)
        ->and($events[0]->productVariationId->equals($variation->getId()))->toBeTrue();
});

it('reprices the variation and marks price dirty', function () {
    $variation = makeProductVariation();
    $variation->markAsPersisted();

    (new ProductVariationCrmContext($variation))->reprice(Cents::fromInt(12000));

    expect($variation->isPropertyDirty('price'))->toBeTrue()
        ->and($variation->getPrice()->getValue())->toBe(12000);
});

it('updates the weight and quantity and marks them dirty', function () {
    $variation = makeProductVariation();
    $variation->markAsPersisted();

    (new ProductVariationCrmContext($variation))
        ->setWeight(Weight::fromInt(300))
        ->setQuantity(Quantity::fromInt(20));

    expect($variation->isPropertyDirty('weight'))->toBeTrue()
        ->and($variation->isPropertyDirty('quantity'))->toBeTrue()
        ->and($variation->getWeight()->getValue())->toBe(300)
        ->and($variation->getQuantity()->getValue())->toBe(20);
});

it('updates the frontpad id and external codes and marks them dirty', function () {
    $variation = makeProductVariation();
    $variation->markAsPersisted();

    (new ProductVariationCrmContext($variation))
        ->setFrontpadId(FrontpadId::fromInt(99))
        ->setExternalCodes(ExternalCodes::fromArray(['glovo' => '99999']));

    expect($variation->isPropertyDirty('frontpadId'))->toBeTrue()
        ->and($variation->isPropertyDirty('externalCodes'))->toBeTrue()
        ->and($variation->getFrontpadId()->getValue())->toBe(99)
        ->and($variation->getExternalCodes()->toArray())->toBe(['glovo' => '99999']);
});

it('rejects a negative price', function () {
    Cents::fromInt(-1);
})->throws(DomainException::class);

it('rejects a negative weight', function () {
    Weight::fromInt(-1);
})->throws(DomainException::class);

it('rejects a negative quantity', function () {
    Quantity::fromInt(-1);
})->throws(DomainException::class);
