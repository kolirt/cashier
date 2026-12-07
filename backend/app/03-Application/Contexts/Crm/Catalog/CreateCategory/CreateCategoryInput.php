<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\CreateCategory;

final readonly class CreateCategoryInput
{
    /**
     * @param  array<string, string>  $name  Locale => value map.
     */
    public function __construct(
        public string $actingUserId,
        public string $regionId,
        public array $name,
        public bool $isActive,
        public int $sortOrder,
    ) {}
}
