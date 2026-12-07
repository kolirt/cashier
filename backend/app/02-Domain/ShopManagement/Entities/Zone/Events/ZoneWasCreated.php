<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Zone\Events;

use App\Domain\ShopManagement\Entities\Zone\Zone;
use App\Shared\Events\Event;

final readonly class ZoneWasCreated extends Event
{
    public function __construct(
        public Zone $zone,
    ) {
        parent::__construct();
    }
}
