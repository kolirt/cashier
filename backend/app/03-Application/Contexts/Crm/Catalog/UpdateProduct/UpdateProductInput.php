<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\UpdateProduct;

final readonly class UpdateProductInput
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
        public string $id,
        public ?string $categoryId,
        public array $name,
        public ?array $description,
        public int $sortOrder,
        public array $tagIds,
        public array $ingredientIds,
        public array $optionIds,
    ) {}
}
