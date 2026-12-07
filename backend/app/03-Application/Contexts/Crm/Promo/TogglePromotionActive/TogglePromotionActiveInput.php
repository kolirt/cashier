<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\TogglePromotionActive;

final readonly class TogglePromotionActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
