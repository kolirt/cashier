<?php

declare(strict_types=1);

use App\Domain\Example\Entities\Example\Contexts\ExampleCrmContext;
use App\Domain\Example\Entities\Example\Events\ExampleWasCreated;
use App\Domain\Example\Entities\Example\Example;
use App\Domain\Example\Entities\Example\ValueObjects\ExampleName;

it('marks a freshly created example as created and dirty', function () {
    $example = Example::create(ExampleName::fromString('Widget'));

    expect($example->isCreated())->toBeTrue()
        ->and($example->isDirty())->toBeTrue()
        ->and($example->getName()->getValue())->toBe('Widget');
});

it('records an ExampleWasCreated event when created through the crm context', function () {
    $example = ExampleCrmContext::create(ExampleName::fromString('Widget'))->getExample();

    $events = $example->releaseEvents();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(ExampleWasCreated::class)
        ->and($events[0]->example)->toBe($example);
});

it('marks the name property dirty when changed', function () {
    $example = Example::create(ExampleName::fromString('Widget'));
    $example->markAsPersisted();

    $example->changeName(ExampleName::fromString('Gadget'));

    expect($example->isDirty())->toBeTrue()
        ->and($example->isPropertyDirty('name'))->toBeTrue()
        ->and($example->getName()->getValue())->toBe('Gadget');
});
