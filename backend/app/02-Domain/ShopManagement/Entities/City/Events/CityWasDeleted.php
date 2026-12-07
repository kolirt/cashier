<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\City\Events;

use App\Domain\ShopManagement\Entities\City\ValueObjects\CityId;
use App\Shared\Events\Event;

final readonly class CityWasDeleted extends Event
{
    public function __construct(
        public CityId $cityId,
    ) {
        parent::__construct();
    }
}
