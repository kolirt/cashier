<?php

declare(strict_types=1);

use App\Shared\ValueObjects\TranslatableString;

it('builds from an array and reads values by locale', function () {
    $name = TranslatableString::fromArray(['uk' => 'Київ', 'en' => 'Kyiv']);

    expect($name->get('uk'))->toBe('Київ')
        ->and($name->get('en'))->toBe('Kyiv')
        ->and($name->has('uk'))->toBeTrue()
        ->and($name->isEmpty())->toBeFalse();
});

it('falls back to another locale and returns null when absent', function () {
    $name = TranslatableString::fromArray(['uk' => 'Львів']);

    expect($name->get('en', 'uk'))->toBe('Львів')
        ->and($name->get('en'))->toBeNull();
});

it('round-trips through json preserving unicode', function () {
    $name = TranslatableString::fromArray(['uk' => 'Одеса', 'en' => 'Odesa']);

    $restored = TranslatableString::fromJson($name->toJson());

    expect($restored->toArray())->toBe(['uk' => 'Одеса', 'en' => 'Odesa'])
        ->and($restored->equals($name))->toBeTrue()
        ->and($name->toJson())->toContain('Одеса');
});

it('reports an empty map as empty', function () {
    expect(TranslatableString::fromArray([])->isEmpty())->toBeTrue();
});

it('rejects a blank locale key', function () {
    TranslatableString::fromArray(['' => 'value']);
})->throws(DomainException::class);

it('rejects a non-string translation value', function () {
    TranslatableString::fromArray(['uk' => 123]);
})->throws(DomainException::class);

it('throws on malformed json', function () {
    TranslatableString::fromJson('{not-json');
})->throws(DomainException::class);
