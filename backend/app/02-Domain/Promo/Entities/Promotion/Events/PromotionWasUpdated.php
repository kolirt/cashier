<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Promotion\Events;

use App\Domain\Promo\Entities\Promotion\Promotion;
use App\Shared\Events\Event;

final readonly class PromotionWasUpdated extends Event
{
    public function __construct(
        public Promotion $promotion,
    ) {
        parent::__construct();
    }
}
