<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeleteCity;

final readonly class DeleteCityInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
