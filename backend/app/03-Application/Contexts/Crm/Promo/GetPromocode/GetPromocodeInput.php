<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\GetPromocode;

final readonly class GetPromocodeInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
