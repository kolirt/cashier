<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetZone;

final readonly class GetZoneInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
