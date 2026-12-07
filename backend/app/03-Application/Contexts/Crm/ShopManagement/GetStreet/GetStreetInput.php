<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetStreet;

final readonly class GetStreetInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
