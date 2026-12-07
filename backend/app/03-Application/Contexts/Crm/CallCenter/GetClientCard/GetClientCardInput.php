<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\CallCenter\GetClientCard;

final readonly class GetClientCardInput
{
    public function __construct(
        public string $actingUserId,
        public string $shopId,
        public string $phone,
    ) {}
}
