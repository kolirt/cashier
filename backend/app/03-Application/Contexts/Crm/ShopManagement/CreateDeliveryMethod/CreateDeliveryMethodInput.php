<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreateDeliveryMethod;

final readonly class CreateDeliveryMethodInput
{
    /**
     * @param  array<string, string>  $name  Locale => value map.
     */
    public function __construct(
        public string $actingUserId,
        public string $regionId,
        public array $name,
        public string $type,
        public bool $isActive,
        public int $sortOrder,
    ) {}
}
