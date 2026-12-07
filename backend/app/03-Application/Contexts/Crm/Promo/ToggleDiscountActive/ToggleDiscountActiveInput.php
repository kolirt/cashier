<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\ToggleDiscountActive;

final readonly class ToggleDiscountActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
