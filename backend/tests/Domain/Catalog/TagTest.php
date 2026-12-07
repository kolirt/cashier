<?php

declare(strict_types=1);

use App\Domain\Catalog\Entities\Tag\Contexts\TagCrmContext;
use App\Domain\Catalog\Entities\Tag\Events\TagWasCreated;
use App\Domain\Catalog\Entities\Tag\Events\TagWasDeleted;
use App\Domain\Catalog\Entities\Tag\Tag;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;

function makeTag(): Tag
{
    return Tag::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Гостре', 'en' => 'Spicy']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(5),
    );
}

it('creates a tag with a localized name', function () {
    $tag = makeTag();

    expect($tag->isCreated())->toBeTrue()
        ->and($tag->getName()->get('uk'))->toBe('Гостре')
        ->and($tag->getName()->get('en'))->toBe('Spicy')
        ->and($tag->getSortOrder()->getValue())->toBe(5)
        ->and($tag->getIsActive()->getValue())->toBeTrue();
});

it('records a TagWasCreated event through the crm context', function () {
    $tag = TagCrmContext::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Нове']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    )->getTag();

    expect($tag->releaseEvents()[0])->toBeInstanceOf(TagWasCreated::class);
});

it('records a TagWasDeleted event carrying the id', function () {
    $tag = makeTag();

    (new TagCrmContext($tag))->recordDeleted();

    $events = $tag->releaseEvents();

    expect($events[0])->toBeInstanceOf(TagWasDeleted::class)
        ->and($events[0]->tagId->equals($tag->getId()))->toBeTrue();
});

it('renames the tag and marks name dirty', function () {
    $tag = makeTag();
    $tag->markAsPersisted();

    (new TagCrmContext($tag))->rename(TranslatableString::fromArray(['uk' => 'Солодке']));

    expect($tag->isPropertyDirty('name'))->toBeTrue()
        ->and($tag->getName()->get('uk'))->toBe('Солодке');
});

it('rejects a tag with no localized name', function () {
    Tag::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray([]),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );
})->throws(DomainException::class);

it('rejects a negative sort order', function () {
    SortOrder::fromInt(-1);
})->throws(DomainException::class);
