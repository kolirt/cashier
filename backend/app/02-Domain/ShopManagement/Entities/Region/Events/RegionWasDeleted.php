<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Region\Events;

use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\Events\Event;

final readonly class RegionWasDeleted extends Event
{
    public function __construct(
        public RegionId $regionId,
    ) {
        parent::__construct();
    }
}
