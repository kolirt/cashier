<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\GetPage;

final readonly class GetPageInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
