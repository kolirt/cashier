<?php

declare(strict_types=1);

use App\Domain\Content\Enums\PageFieldType;
use App\Domain\Content\ValueObjects\PageAdditionStructure;

it('accepts a valid schema and exposes fields, rules and casts', function () {
    $structure = PageAdditionStructure::fromArray([
        'heading' => ['label' => 'Заголовок', 'type' => 'input', 'rules' => 'required|string|max:255', 'cast' => null],
        'count' => ['label' => 'Кількість', 'type' => 'input', 'rules' => ['required', 'integer'], 'cast' => 'int'],
        'image' => ['label' => 'Зображення', 'type' => 'image', 'rules' => 'nullable', 'cast' => null],
    ]);

    expect($structure->fieldKeys())->toBe(['heading', 'count', 'image'])
        ->and($structure->typeOf('heading'))->toBe(PageFieldType::Input)
        ->and($structure->rulesOf('heading'))->toBe(['required', 'string', 'max:255'])
        ->and($structure->rulesOf('count'))->toBe(['required', 'integer'])
        ->and($structure->castOf('count'))->toBe('int');
});

it('marks only cast-less text fields as translatable', function () {
    $structure = PageAdditionStructure::fromArray([
        'heading' => ['label' => 'Заголовок', 'type' => 'input', 'rules' => 'required|string', 'cast' => null],
        'text' => ['label' => 'Текст', 'type' => 'textarea', 'rules' => 'nullable|string', 'cast' => null],
        'count' => ['label' => 'Кількість', 'type' => 'input', 'rules' => 'required|integer', 'cast' => 'int'],
        'image' => ['label' => 'Зображення', 'type' => 'image', 'rules' => 'nullable', 'cast' => null],
        'flag' => ['label' => 'Прапорець', 'type' => 'boolean', 'rules' => 'required|boolean', 'cast' => 'bool'],
        'icon' => ['label' => 'Іконка', 'type' => 'icon-select', 'rules' => 'required|string', 'cast' => null],
    ]);

    expect($structure->isTranslatable('heading'))->toBeTrue()
        ->and($structure->isTranslatable('text'))->toBeTrue()
        ->and($structure->isTranslatable('count'))->toBeFalse() // cast → raw scalar
        ->and($structure->isTranslatable('image'))->toBeFalse()
        ->and($structure->isTranslatable('flag'))->toBeFalse()
        ->and($structure->isTranslatable('icon'))->toBeFalse()
        ->and($structure->isFile('image'))->toBeTrue()
        ->and($structure->toArray()['heading']['translatable'])->toBeTrue();
});

it('rejects an empty schema', function () {
    PageAdditionStructure::fromArray([]);
})->throws(DomainException::class);

it('rejects an unknown field type', function () {
    PageAdditionStructure::fromArray([
        'x' => ['label' => 'X', 'type' => 'wysiwyg', 'rules' => 'required'],
    ]);
})->throws(DomainException::class);

it('rejects a field without a label or rules', function () {
    expect(fn () => PageAdditionStructure::fromArray([
        'x' => ['label' => '', 'type' => 'input', 'rules' => 'required'],
    ]))->toThrow(DomainException::class)
        ->and(fn () => PageAdditionStructure::fromArray([
            'x' => ['label' => 'X', 'type' => 'input', 'rules' => ''],
        ]))->toThrow(DomainException::class);
});

it('rejects non-string rules entries and invalid field keys', function () {
    expect(fn () => PageAdditionStructure::fromArray([
        'x' => ['label' => 'X', 'type' => 'input', 'rules' => [123]],
    ]))->toThrow(DomainException::class)
        ->and(fn () => PageAdditionStructure::fromArray([
            'Bad Key' => ['label' => 'X', 'type' => 'input', 'rules' => 'required'],
        ]))->toThrow(DomainException::class);
});

it('rejects an unknown cast', function () {
    PageAdditionStructure::fromArray([
        'x' => ['label' => 'X', 'type' => 'input', 'rules' => 'required', 'cast' => 'float'],
    ]);
})->throws(DomainException::class);
