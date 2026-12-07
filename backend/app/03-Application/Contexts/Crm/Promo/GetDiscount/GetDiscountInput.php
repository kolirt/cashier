<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\GetDiscount;

final readonly class GetDiscountInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
