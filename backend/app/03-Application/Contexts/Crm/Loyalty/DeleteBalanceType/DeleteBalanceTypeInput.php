<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\DeleteBalanceType;

final readonly class DeleteBalanceTypeInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
