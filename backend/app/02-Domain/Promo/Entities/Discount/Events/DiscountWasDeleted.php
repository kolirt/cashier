<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Discount\Events;

use App\Domain\Promo\Entities\Discount\ValueObjects\DiscountId;
use App\Shared\Events\Event;

final readonly class DiscountWasDeleted extends Event
{
    public function __construct(
        public DiscountId $discountId,
    ) {
        parent::__construct();
    }
}
