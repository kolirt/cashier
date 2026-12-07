<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Loyalty\GetBalanceType;

final readonly class GetBalanceTypeInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
