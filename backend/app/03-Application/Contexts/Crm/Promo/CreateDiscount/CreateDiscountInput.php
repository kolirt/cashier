<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\CreateDiscount;

final readonly class CreateDiscountInput
{
    public function __construct(
        public string $actingUserId,
        public string $regionId,
        public string $productVariationId,
        public int $price,
        public ?string $startAt,
        public ?string $endAt,
        public ?int $quantity,
        public bool $isActive,
    ) {}
}
