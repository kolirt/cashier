<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\CreateProduct;

final readonly class CreateProductInput
{
    /**
     * @param  array<string, string>  $name  Locale => value map.
     * @param  ?array<string, string>  $description  Locale => value map.
     * @param  list<string>  $tagIds
     * @param  list<string>  $ingredientIds
     * @param  list<string>  $optionIds
     */
    public function __construct(
        public string $actingUserId,
        public string $regionId,
        public ?string $categoryId,
        public array $name,
        public ?array $description,
        public bool $isActive,
        public int $sortOrder,
        public array $tagIds,
        public array $ingredientIds,
        public array $optionIds,
    ) {}
}
