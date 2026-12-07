<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\GetCity;

final readonly class GetCityInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
