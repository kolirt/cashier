<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Region\Events;

use App\Domain\ShopManagement\Entities\Region\Region;
use App\Shared\Events\Event;

final readonly class RegionWasCreated extends Event
{
    public function __construct(
        public Region $region,
    ) {
        parent::__construct();
    }
}
