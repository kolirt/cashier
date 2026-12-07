<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\UpdateDeliveryMethod;

final readonly class UpdateDeliveryMethodInput
{
    /**
     * @param  array<string, string>  $name  Locale => value map.
     */
    public function __construct(
        public string $actingUserId,
        public string $id,
        public array $name,
        public string $type,
        public int $sortOrder,
    ) {}
}
