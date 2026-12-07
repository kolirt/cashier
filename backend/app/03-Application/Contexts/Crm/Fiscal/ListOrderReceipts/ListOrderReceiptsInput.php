<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\ListOrderReceipts;

final readonly class ListOrderReceiptsInput
{
    public function __construct(
        public string $actingUserId,
        public string $orderId,
    ) {}
}
