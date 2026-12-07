<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\UpdateIngredient;

final readonly class UpdateIngredientInput
{
    /**
     * @param  array<string, string>  $name  Locale => value map.
     * @param  array<string, string>|null  $externalCodes  Aggregator => code map.
     */
    public function __construct(
        public string $actingUserId,
        public string $id,
        public ?int $frontpadId,
        public ?array $externalCodes,
        public array $name,
        public int $sortOrder,
    ) {}
}
