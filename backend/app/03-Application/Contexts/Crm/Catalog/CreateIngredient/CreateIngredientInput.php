<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\CreateIngredient;

final readonly class CreateIngredientInput
{
    /**
     * @param  array<string, string>  $name  Locale => value map.
     * @param  array<string, string>|null  $externalCodes  Aggregator => code map.
     */
    public function __construct(
        public string $actingUserId,
        public string $regionId,
        public ?int $frontpadId,
        public ?array $externalCodes,
        public array $name,
        public bool $isActive,
        public int $sortOrder,
    ) {}
}
