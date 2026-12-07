<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Promo\TogglePromocodeActive;

final readonly class TogglePromocodeActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
