<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\Shared;

use App\Domain\Catalog\Entities\Ingredient\Ingredient;
use App\Shared\DTOs\DtoResponse;

final readonly class IngredientResponse extends DtoResponse
{
    /**
     * @param  array<string, string>  $name
     * @param  array<string, string>|null  $externalCodes
     */
    public function __construct(
        public string $id,
        public string $regionId,
        public ?int $frontpadId,
        public ?array $externalCodes,
        public array $name,
        public bool $isActive,
        public int $sortOrder,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Ingredient $ingredient): self
    {
        return new self(
            id: $ingredient->getId()->getValueAsString(),
            regionId: $ingredient->getRegionId()->getValueAsString(),
            frontpadId: $ingredient->getFrontpadId()?->getValue(),
            externalCodes: $ingredient->getExternalCodes()?->toArray(),
            name: $ingredient->getName()->toArray(),
            isActive: $ingredient->getIsActive()->getValue(),
            sortOrder: $ingredient->getSortOrder()->getValue(),
            createdAt: $ingredient->getCreatedAt()->format('c'),
            updatedAt: $ingredient->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->regionId,
            'frontpad_id' => $this->frontpadId,
            'external_codes' => is_null($this->externalCodes) ? null : (object) $this->externalCodes,
            'name' => (object) $this->name,
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
