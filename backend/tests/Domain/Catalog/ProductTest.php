<?php

declare(strict_types=1);

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Domain\Catalog\Entities\Option\ValueObjects\OptionId;
use App\Domain\Catalog\Entities\Product\Contexts\ProductCrmContext;
use App\Domain\Catalog\Entities\Product\Events\ProductWasCreated;
use App\Domain\Catalog\Entities\Product\Events\ProductWasDeleted;
use App\Domain\Catalog\Entities\Product\Product;
use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;

function makeProduct(): Product
{
    return Product::create(
        regionId: RegionId::generate(),
        categoryId: CategoryId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Піца Маргарита', 'en' => 'Margherita Pizza']),
        description: TranslatableString::fromArray(['uk' => 'Класична піца']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(5),
        tagIds: [TagId::generate()],
        ingredientIds: [IngredientId::generate(), IngredientId::generate()],
        optionIds: [OptionId::generate()],
    );
}

it('creates a product with a localized name, description and ids', function () {
    $product = makeProduct();

    expect($product->isCreated())->toBeTrue()
        ->and($product->getName()->get('uk'))->toBe('Піца Маргарита')
        ->and($product->getDescription()->get('uk'))->toBe('Класична піца')
        ->and($product->getSortOrder()->getValue())->toBe(5)
        ->and($product->getIsActive()->getValue())->toBeTrue()
        ->and($product->getTagIds())->toHaveCount(1)
        ->and($product->getIngredientIds())->toHaveCount(2)
        ->and($product->getOptionIds())->toHaveCount(1);
});

it('creates a product with a null category and null description', function () {
    $product = Product::create(
        regionId: RegionId::generate(),
        categoryId: null,
        name: TranslatableString::fromArray(['uk' => 'Роли']),
        description: null,
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
        tagIds: [],
        ingredientIds: [],
        optionIds: [],
    );

    expect($product->getCategoryId())->toBeNull()
        ->and($product->getDescription())->toBeNull();
});

it('records a ProductWasCreated event through the crm context', function () {
    $product = ProductCrmContext::create(
        regionId: RegionId::generate(),
        categoryId: null,
        name: TranslatableString::fromArray(['uk' => 'Суші']),
        description: null,
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
        tagIds: [],
        ingredientIds: [],
        optionIds: [],
    )->getProduct();

    expect($product->releaseEvents()[0])->toBeInstanceOf(ProductWasCreated::class);
});

it('records a ProductWasDeleted event carrying the id', function () {
    $product = makeProduct();

    (new ProductCrmContext($product))->recordDeleted();

    $events = $product->releaseEvents();

    expect($events[0])->toBeInstanceOf(ProductWasDeleted::class)
        ->and($events[0]->productId->equals($product->getId()))->toBeTrue();
});

it('renames and redescribes the product and marks properties dirty', function () {
    $product = makeProduct();
    $product->markAsPersisted();

    (new ProductCrmContext($product))
        ->rename(TranslatableString::fromArray(['uk' => 'Нова назва']))
        ->redescribe(TranslatableString::fromArray(['uk' => 'Новий опис']));

    expect($product->isPropertyDirty('name'))->toBeTrue()
        ->and($product->isPropertyDirty('description'))->toBeTrue()
        ->and($product->getName()->get('uk'))->toBe('Нова назва')
        ->and($product->getDescription()->get('uk'))->toBe('Новий опис');
});

it('recategorizes the product and marks the category dirty', function () {
    $product = makeProduct();
    $product->markAsPersisted();

    $newCategory = CategoryId::generate();

    (new ProductCrmContext($product))->recategorize($newCategory);

    expect($product->isPropertyDirty('categoryId'))->toBeTrue()
        ->and($product->getCategoryId()->equals($newCategory))->toBeTrue();
});

it('syncs tags, ingredients and options and marks them dirty', function () {
    $product = makeProduct();
    $product->markAsPersisted();

    $newTagIds = [TagId::generate(), TagId::generate()];
    $newIngredientIds = [IngredientId::generate()];
    $newOptionIds = [];

    (new ProductCrmContext($product))
        ->syncTags($newTagIds)
        ->syncIngredients($newIngredientIds)
        ->syncOptions($newOptionIds);

    expect($product->isPropertyDirty('tagIds'))->toBeTrue()
        ->and($product->isPropertyDirty('ingredientIds'))->toBeTrue()
        ->and($product->getTagIds())->toHaveCount(2)
        ->and($product->getIngredientIds())->toHaveCount(1)
        ->and($product->getOptionIds())->toBe([]);
});

it('rejects a product with no localized name', function () {
    Product::create(
        regionId: RegionId::generate(),
        categoryId: null,
        name: TranslatableString::fromArray([]),
        description: null,
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
        tagIds: [],
        ingredientIds: [],
        optionIds: [],
    );
})->throws(DomainException::class);
