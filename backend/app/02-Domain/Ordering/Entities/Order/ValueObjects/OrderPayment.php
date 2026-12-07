<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\ValueObjects;

use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;

/**
 * The chosen payment method snapshot: its id plus the type code and display
 * name captured at checkout (so a later rename of the method never rewrites a
 * historical order).
 */
final readonly class OrderPayment
{
    public function __construct(
        public PaymentMethodId $methodId,
        public string $code,
        public string $name,
    ) {}
}
