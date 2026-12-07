<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\CreateProductVariation;

final readonly class CreateProductVariationInput
{
    /**
     * @param  array<string, string>|null  $externalCodes  Aggregator => code map.
     */
    public function __construct(
        public string $actingUserId,
        public string $productId,
        public ?int $frontpadId,
        public ?array $externalCodes,
        public int $price,
        public ?int $weight,
        public ?int $quantity,
        public bool $isActive,
        public int $sortOrder,
    ) {}
}
