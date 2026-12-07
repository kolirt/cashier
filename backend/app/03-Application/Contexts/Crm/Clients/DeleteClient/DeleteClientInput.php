<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Clients\DeleteClient;

final readonly class DeleteClientInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
