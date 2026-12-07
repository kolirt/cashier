<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Zone\Events;

use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneId;
use App\Shared\Events\Event;

final readonly class ZoneWasDeleted extends Event
{
    public function __construct(
        public ZoneId $zoneId,
    ) {
        parent::__construct();
    }
}
