<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Kitchen\Events;

use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Shared\Events\Event;

final readonly class KitchenWasDeleted extends Event
{
    public function __construct(
        public KitchenId $kitchenId,
    ) {
        parent::__construct();
    }
}
