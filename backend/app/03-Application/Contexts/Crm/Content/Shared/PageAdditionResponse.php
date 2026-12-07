<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\Shared;

use App\Domain\Content\Entities\PageAddition\PageAddition;
use App\Shared\DTOs\DtoResponse;

/**
 * A page block for the CRM editor: schema + current data. `files` is
 * intentionally not part of this DTO — the Infrastructure controller enriches
 * the rendered array with the block's uploaded files (see PageController).
 */
final readonly class PageAdditionResponse extends DtoResponse
{
    /**
     * @param  array<string, array{label: string, type: string, rules: string|list<string>, cast: string|null, translatable: bool}>|null  $objectStructure
     * @param  array<string, mixed>|null  $objectData
     * @param  array<string, array{label: string, type: string, rules: string|list<string>, cast: string|null, translatable: bool}>|null  $arrayStructure
     * @param  list<array<string, mixed>>|null  $arrayData
     */
    public function __construct(
        public string $id,
        public string $key,
        public string $title,
        public ?string $description,
        public ?string $arrayItemTitle,
        public ?array $objectStructure,
        public ?array $objectData,
        public ?array $arrayStructure,
        public ?array $arrayData,
        public int $sortOrder,
    ) {}

    public static function fromEntity(PageAddition $addition): self
    {
        return new self(
            id: $addition->getId()->getValueAsString(),
            key: $addition->getKey()->getValue(),
            title: $addition->getTitle()->getValue(),
            description: $addition->getDescription()?->getValue(),
            arrayItemTitle: $addition->getArrayItemTitle()?->getValue(),
            objectStructure: $addition->getObjectStructure()?->toArray(),
            objectData: $addition->getObjectData(),
            arrayStructure: $addition->getArrayStructure()?->toArray(),
            arrayData: $addition->getArrayData(),
            sortOrder: $addition->getSortOrder()->getValue(),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'title' => $this->title,
            'description' => $this->description,
            'array_item_title' => $this->arrayItemTitle,
            'object_structure' => is_null($this->objectStructure) ? null : (object) $this->objectStructure,
            'object_data' => is_null($this->objectData) ? null : (object) $this->objectData,
            'array_structure' => is_null($this->arrayStructure) ? null : (object) $this->arrayStructure,
            'array_data' => $this->arrayData,
            'sort_order' => $this->sortOrder,
        ];
    }
}
