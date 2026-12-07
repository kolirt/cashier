<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Fiscal\GetReceiptPage;

final readonly class GetReceiptPageInput
{
    public function __construct(
        public string $shopId,
        public string $uid,
    ) {}
}
