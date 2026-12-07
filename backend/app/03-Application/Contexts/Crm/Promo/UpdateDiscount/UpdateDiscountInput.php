<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\UpdateDiscount;

final readonly class UpdateDiscountInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
        public int $price,
        public ?string $startAt,
        public ?string $endAt,
        public ?int $quantity,
    ) {}
}
