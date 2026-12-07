<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeleteRegion;

final readonly class DeleteRegionInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
