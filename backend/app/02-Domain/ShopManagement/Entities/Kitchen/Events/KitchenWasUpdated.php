<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Kitchen\Events;

use App\Domain\ShopManagement\Entities\Kitchen\Kitchen;
use App\Shared\Events\Event;

final readonly class KitchenWasUpdated extends Event
{
    public function __construct(
        public Kitchen $kitchen,
    ) {
        parent::__construct();
    }
}
