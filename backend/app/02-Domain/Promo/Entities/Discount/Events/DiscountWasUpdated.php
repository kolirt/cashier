<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Discount\Events;

use App\Domain\Promo\Entities\Discount\Discount;
use App\Shared\Events\Event;

final readonly class DiscountWasUpdated extends Event
{
    public function __construct(
        public Discount $discount,
    ) {
        parent::__construct();
    }
}
