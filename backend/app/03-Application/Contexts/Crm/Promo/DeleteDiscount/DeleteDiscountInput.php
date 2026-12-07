<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\DeleteDiscount;

final readonly class DeleteDiscountInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
