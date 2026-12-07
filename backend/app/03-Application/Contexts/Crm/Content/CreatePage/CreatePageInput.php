<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\CreatePage;

final readonly class CreatePageInput
{
    /**
     * @param  array<string, string>  $title  Locale => value map.
     */
    public function __construct(
        public string $actingUserId,
        public string $shopId,
        public string $key,
        public array $title,
    ) {}
}
