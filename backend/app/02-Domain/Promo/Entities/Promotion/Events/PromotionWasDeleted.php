<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Promotion\Events;

use App\Domain\Promo\Entities\Promotion\ValueObjects\PromotionId;
use App\Shared\Events\Event;

final readonly class PromotionWasDeleted extends Event
{
    public function __construct(
        public PromotionId $promotionId,
    ) {
        parent::__construct();
    }
}
