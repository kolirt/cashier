<?php

declare(strict_types=1);

use App\Domain\Catalog\Entities\Option\Contexts\OptionCrmContext;
use App\Domain\Catalog\Entities\Option\Events\OptionWasCreated;
use App\Domain\Catalog\Entities\Option\Events\OptionWasDeleted;
use App\Domain\Catalog\Entities\Option\Option;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\ValueObjects\TranslatableString;

function makeOption(): Option
{
    return Option::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Великий', 'en' => 'Large']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(5),
    );
}

it('creates an option with a localized name', function () {
    $option = makeOption();

    expect($option->isCreated())->toBeTrue()
        ->and($option->getName()->get('uk'))->toBe('Великий')
        ->and($option->getName()->get('en'))->toBe('Large')
        ->and($option->getSortOrder()->getValue())->toBe(5)
        ->and($option->getIsActive()->getValue())->toBeTrue();
});

it('records an OptionWasCreated event through the crm context', function () {
    $option = OptionCrmContext::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Новий']),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    )->getOption();

    expect($option->releaseEvents()[0])->toBeInstanceOf(OptionWasCreated::class);
});

it('records an OptionWasDeleted event carrying the id', function () {
    $option = makeOption();

    (new OptionCrmContext($option))->recordDeleted();

    $events = $option->releaseEvents();

    expect($events[0])->toBeInstanceOf(OptionWasDeleted::class)
        ->and($events[0]->optionId->equals($option->getId()))->toBeTrue();
});

it('renames the option and marks name dirty', function () {
    $option = makeOption();
    $option->markAsPersisted();

    (new OptionCrmContext($option))->rename(TranslatableString::fromArray(['uk' => 'Малий']));

    expect($option->isPropertyDirty('name'))->toBeTrue()
        ->and($option->getName()->get('uk'))->toBe('Малий');
});

it('rejects an option with no localized name', function () {
    Option::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray([]),
        isActive: IsActive::fromBool(true),
        sortOrder: SortOrder::fromInt(0),
    );
})->throws(DomainException::class);

it('rejects a negative sort order', function () {
    SortOrder::fromInt(-1);
})->throws(DomainException::class);
