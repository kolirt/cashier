<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\UpdateTag;

final readonly class UpdateTagInput
{
    /**
     * @param  array<string, string>  $name  Locale => value map.
     */
    public function __construct(
        public string $actingUserId,
        public string $id,
        public array $name,
        public int $sortOrder,
    ) {}
}
