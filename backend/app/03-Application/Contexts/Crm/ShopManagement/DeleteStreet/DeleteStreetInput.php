<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\DeleteStreet;

final readonly class DeleteStreetInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
