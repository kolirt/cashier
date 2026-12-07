<?php

declare(strict_types=1);

use App\Domain\Catalog\Entities\Category\Category;
use App\Domain\Catalog\Entities\Category\Contexts\CategoryCrmContext;
use App\Domain\Catalog\Entities\Category\Events\CategoryWasCreated;
use App\Domain\Catalog\Entities\Category\Events\CategoryWasDeleted;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;

function makeCategory(): Category
{
    return Category::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Піца', 'en' => 'Pizza']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(5),
    );
}

it('creates a category with a localized name', function () {
    $category = makeCategory();

    expect($category->isCreated())->toBeTrue()
        ->and($category->getName()->get('uk'))->toBe('Піца')
        ->and($category->getName()->get('en'))->toBe('Pizza')
        ->and($category->getSortOrder()->getValue())->toBe(5)
        ->and($category->getIsActive()->getValue())->toBeTrue();
});

it('records a CategoryWasCreated event through the crm context', function () {
    $category = CategoryCrmContext::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Суші']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    )->getCategory();

    expect($category->releaseEvents()[0])->toBeInstanceOf(CategoryWasCreated::class);
});

it('records a CategoryWasDeleted event carrying the id', function () {
    $category = makeCategory();

    (new CategoryCrmContext($category))->recordDeleted();

    $events = $category->releaseEvents();

    expect($events[0])->toBeInstanceOf(CategoryWasDeleted::class)
        ->and($events[0]->categoryId->equals($category->getId()))->toBeTrue();
});

it('renames the category and marks name dirty', function () {
    $category = makeCategory();
    $category->markAsPersisted();

    (new CategoryCrmContext($category))->rename(TranslatableString::fromArray(['uk' => 'Роли']));

    expect($category->isPropertyDirty('name'))->toBeTrue()
        ->and($category->getName()->get('uk'))->toBe('Роли');
});

it('rejects a category with no localized name', function () {
    Category::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray([]),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );
})->throws(DomainException::class);

it('rejects a negative sort order', function () {
    SortOrder::fromInt(-1);
})->throws(DomainException::class);
