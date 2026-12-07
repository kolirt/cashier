<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\DeletePage;

final readonly class DeletePageInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
