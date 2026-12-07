<?php

declare(strict_types=1);

use App\Domain\Catalog\Entities\Ingredient\Contexts\IngredientCrmContext;
use App\Domain\Catalog\Entities\Ingredient\Events\IngredientWasCreated;
use App\Domain\Catalog\Entities\Ingredient\Events\IngredientWasDeleted;
use App\Domain\Catalog\Entities\Ingredient\Ingredient;
use App\Domain\Catalog\ValueObjects\ExternalCodes;
use App\Domain\Catalog\ValueObjects\FrontpadId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;

function makeIngredient(): Ingredient
{
    return Ingredient::create(
        regionId: RegionId::generate(),
        frontpadId: FrontpadId::fromInt(42),
        externalCodes: ExternalCodes::fromArray(['glovo' => '12345']),
        name: TranslatableString::fromArray(['uk' => 'Сир', 'en' => 'Cheese']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(5),
    );
}

it('creates an ingredient with a localized name', function () {
    $ingredient = makeIngredient();

    expect($ingredient->isCreated())->toBeTrue()
        ->and($ingredient->getName()->get('uk'))->toBe('Сир')
        ->and($ingredient->getName()->get('en'))->toBe('Cheese')
        ->and($ingredient->getSortOrder()->getValue())->toBe(5)
        ->and($ingredient->getIsActive()->getValue())->toBeTrue();
});

it('carries an optional frontpad id and external codes', function () {
    $ingredient = makeIngredient();

    expect($ingredient->getFrontpadId()->getValue())->toBe(42)
        ->and($ingredient->getExternalCodes()->toArray())->toBe(['glovo' => '12345']);
});

it('allows a null frontpad id and external codes', function () {
    $ingredient = Ingredient::create(
        regionId: RegionId::generate(),
        frontpadId: null,
        externalCodes: null,
        name: TranslatableString::fromArray(['uk' => 'Цибуля']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );

    expect($ingredient->getFrontpadId())->toBeNull()
        ->and($ingredient->getExternalCodes())->toBeNull();
});

it('records an IngredientWasCreated event through the crm context', function () {
    $ingredient = IngredientCrmContext::create(
        regionId: RegionId::generate(),
        frontpadId: null,
        externalCodes: null,
        name: TranslatableString::fromArray(['uk' => 'Нове']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    )->getIngredient();

    expect($ingredient->releaseEvents()[0])->toBeInstanceOf(IngredientWasCreated::class);
});

it('records an IngredientWasDeleted event carrying the id', function () {
    $ingredient = makeIngredient();

    (new IngredientCrmContext($ingredient))->recordDeleted();

    $events = $ingredient->releaseEvents();

    expect($events[0])->toBeInstanceOf(IngredientWasDeleted::class)
        ->and($events[0]->ingredientId->equals($ingredient->getId()))->toBeTrue();
});

it('renames the ingredient and marks name dirty', function () {
    $ingredient = makeIngredient();
    $ingredient->markAsPersisted();

    (new IngredientCrmContext($ingredient))->rename(TranslatableString::fromArray(['uk' => 'Бринза']));

    expect($ingredient->isPropertyDirty('name'))->toBeTrue()
        ->and($ingredient->getName()->get('uk'))->toBe('Бринза');
});

it('updates the frontpad id and external codes and marks them dirty', function () {
    $ingredient = makeIngredient();
    $ingredient->markAsPersisted();

    (new IngredientCrmContext($ingredient))
        ->setFrontpadId(FrontpadId::fromInt(99))
        ->setExternalCodes(ExternalCodes::fromArray(['glovo' => '99999']));

    expect($ingredient->isPropertyDirty('frontpadId'))->toBeTrue()
        ->and($ingredient->isPropertyDirty('externalCodes'))->toBeTrue()
        ->and($ingredient->getFrontpadId()->getValue())->toBe(99)
        ->and($ingredient->getExternalCodes()->toArray())->toBe(['glovo' => '99999']);
});

it('rejects an ingredient with no localized name', function () {
    Ingredient::create(
        regionId: RegionId::generate(),
        frontpadId: null,
        externalCodes: null,
        name: TranslatableString::fromArray([]),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );
})->throws(DomainException::class);

it('rejects a negative sort order', function () {
    SortOrder::fromInt(-1);
})->throws(DomainException::class);
