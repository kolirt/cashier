<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeleteZone;

final readonly class DeleteZoneInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
