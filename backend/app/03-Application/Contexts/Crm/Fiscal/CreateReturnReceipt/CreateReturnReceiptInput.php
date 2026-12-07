<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\CreateReturnReceipt;

final readonly class CreateReturnReceiptInput
{
    public function __construct(
        public string $actingUserId,
        public string $orderId,
    ) {}
}
