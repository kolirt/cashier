<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\DeletePromocode;

final readonly class DeletePromocodeInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
