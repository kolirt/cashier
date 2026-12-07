<?php

declare(strict_types=1);

use App\Domain\Content\Entities\Page\Contexts\PageCrmContext;
use App\Domain\Content\Entities\Page\Events\PageWasCreated;
use App\Domain\Content\Entities\Page\Page;
use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\Entities\PageAddition\Contexts\PageAdditionCrmContext;
use App\Domain\Content\Entities\PageAddition\PageAddition;
use App\Domain\Content\Enums\PageType;
use App\Domain\Content\ValueObjects\Label;
use App\Domain\Content\ValueObjects\PageAdditionStructure;
use App\Domain\Content\ValueObjects\PageKey;
use App\Domain\Content\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\ValueObjects\TranslatableString;

function makeContentPage(PageType $type = PageType::System): Page
{
    return Page::create(
        shopId: ShopId::generate(),
        type: $type,
        key: PageKey::fromString('home'),
        title: TranslatableString::fromArray(['uk' => 'Головна']),
    );
}

function makeObjectAddition(?array $objectData): PageAddition
{
    return PageAddition::create(
        pageId: PageId::generate(),
        key: PageKey::fromString('benefits'),
        title: Label::fromString('Переваги'),
        description: null,
        objectStructure: PageAdditionStructure::fromArray([
            'heading' => ['label' => 'Заголовок', 'type' => 'input', 'rules' => 'required|string', 'cast' => null],
            'is_visible' => ['label' => 'Показувати', 'type' => 'boolean', 'rules' => 'required|boolean', 'cast' => 'bool'],
        ]),
        objectData: $objectData,
        arrayItemTitle: null,
        arrayStructure: null,
        arrayData: null,
        sortOrder: SortOrder::fromInt(0),
    );
}

it('creates a system page and records the event through the crm context', function () {
    $page = PageCrmContext::create(
        shopId: ShopId::generate(),
        type: PageType::System,
        key: PageKey::fromString('home'),
        title: TranslatableString::fromArray(['uk' => 'Головна']),
    )->getPage();

    expect($page->releaseEvents()[0])->toBeInstanceOf(PageWasCreated::class)
        ->and($page->isSystem())->toBeTrue();
});

it('forbids deleting a system page but allows a custom one', function () {
    expect(fn () => (new PageCrmContext(makeContentPage()))->ensureDeletable())
        ->toThrow(DomainException::class);

    (new PageCrmContext(makeContentPage(PageType::Custom)))->ensureDeletable();

    expect(true)->toBeTrue();
});

it('rejects an invalid page key', function () {
    PageKey::fromString('Not A Key');
})->throws(DomainException::class);

it('stores multilingual values for translatable fields and raw values otherwise', function () {
    $addition = makeObjectAddition([
        'heading' => ['uk' => 'Чому ми', 'en' => 'Why us'],
        'is_visible' => true,
    ]);

    expect($addition->getObjectData()['heading']['en'])->toBe('Why us')
        ->and($addition->getObjectData()['is_visible'])->toBeTrue();
});

it('rejects a raw string in a translatable field', function () {
    makeObjectAddition(['heading' => 'Чому ми', 'is_visible' => true]);
})->throws(DomainException::class);

it('rejects unknown data keys and data without a schema', function () {
    expect(fn () => makeObjectAddition(['unknown' => 'x']))
        ->toThrow(DomainException::class)
        ->and(fn () => PageAddition::create(
            pageId: PageId::generate(),
            key: PageKey::fromString('empty'),
            title: Label::fromString('Порожній'),
            description: null,
            objectStructure: null,
            objectData: null,
            arrayItemTitle: null,
            arrayStructure: null,
            arrayData: null,
            sortOrder: SortOrder::fromInt(0),
        ))->toThrow(DomainException::class);
});

it('updates block data through the context with shape guarding', function () {
    $addition = makeObjectAddition(['heading' => ['uk' => 'Старий'], 'is_visible' => true]);
    $addition->markAsPersisted();

    (new PageAdditionCrmContext($addition))->updateData(
        objectData: ['heading' => ['uk' => 'Новий'], 'is_visible' => false],
        arrayData: null,
    );

    expect($addition->isPropertyDirty('objectData'))->toBeTrue()
        ->and($addition->getObjectData()['heading']['uk'])->toBe('Новий');

    expect(fn () => (new PageAdditionCrmContext($addition))->updateData(
        objectData: ['heading' => 'сирий рядок', 'is_visible' => true],
        arrayData: null,
    ))->toThrow(DomainException::class);
});

it('guards array data items against the array schema', function () {
    $structure = PageAdditionStructure::fromArray([
        'url' => ['label' => 'Посилання', 'type' => 'input', 'rules' => 'required|string', 'cast' => null],
        'image' => ['label' => 'Зображення', 'type' => 'image', 'rules' => 'nullable', 'cast' => null],
    ]);

    $addition = PageAddition::create(
        pageId: PageId::generate(),
        key: PageKey::fromString('banner'),
        title: Label::fromString('Банер'),
        description: null,
        objectStructure: null,
        objectData: null,
        arrayItemTitle: Label::fromString('Банер'),
        arrayStructure: $structure,
        arrayData: [
            ['url' => ['uk' => '/promo'], 'image' => null],
        ],
        sortOrder: SortOrder::fromInt(0),
    );

    expect($addition->getArrayData())->toHaveCount(1);

    expect(fn () => (new PageAdditionCrmContext($addition))->updateData(
        objectData: null,
        arrayData: [['url' => ['uk' => '/promo'], 'image' => 123]],
    ))->toThrow(DomainException::class);
});
