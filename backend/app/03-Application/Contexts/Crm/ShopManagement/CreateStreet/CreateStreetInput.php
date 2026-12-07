<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreateStreet;

final readonly class CreateStreetInput
{
    /**
     * @param  array<string, string>  $name  Locale => value map.
     */
    public function __construct(
        public string $actingUserId,
        public string $cityId,
        public array $name,
        public bool $isActive,
    ) {}
}
