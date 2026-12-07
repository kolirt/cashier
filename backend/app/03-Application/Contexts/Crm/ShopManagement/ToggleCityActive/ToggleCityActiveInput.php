<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\ToggleCityActive;

final readonly class ToggleCityActiveInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
