<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\GetClient;

final readonly class GetClientInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
