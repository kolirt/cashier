<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Checkout;

final readonly class CheckoutBonusWithdraw
{
    public function __construct(
        public string $balanceTypeId,
        public int $amount,
    ) {}
}
