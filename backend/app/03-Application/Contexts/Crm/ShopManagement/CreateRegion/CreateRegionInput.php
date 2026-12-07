<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreateRegion;

final readonly class CreateRegionInput
{
    /**
     * @param  array<string, string>  $name  Locale => value map.
     */
    public function __construct(
        public string $actingUserId,
        public string $shopId,
        public array $name,
        public bool $isActive,
        public int $sortOrder,
    ) {}
}
