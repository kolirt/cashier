<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\ValueObjects;

use App\Domain\Ordering\ValueObjects\Cents;

/**
 * The money breakdown of an order, all in cents:
 * total = subtotal − discount − certificateAmount − bonusAmount + deliveryPrice.
 */
final readonly class OrderTotals
{
    public function __construct(
        public Cents $subtotal,
        public Cents $discount,
        public Cents $deliveryPrice,
        public Cents $certificateAmount,
        public Cents $bonusAmount,
        public Cents $total,
    ) {}
}
