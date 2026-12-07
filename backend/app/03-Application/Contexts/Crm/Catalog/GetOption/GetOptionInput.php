<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\GetOption;

final readonly class GetOptionInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
