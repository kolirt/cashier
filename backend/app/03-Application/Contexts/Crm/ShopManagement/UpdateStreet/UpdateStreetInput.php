<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\UpdateStreet;

final readonly class UpdateStreetInput
{
    /**
     * @param  array<string, string>  $name  Locale => value map.
     */
    public function __construct(
        public string $actingUserId,
        public string $id,
        public array $name,
    ) {}
}
