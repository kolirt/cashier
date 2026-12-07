<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\DeleteTag;

final readonly class DeleteTagInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
