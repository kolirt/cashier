<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\DeleteOption;

final readonly class DeleteOptionInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
