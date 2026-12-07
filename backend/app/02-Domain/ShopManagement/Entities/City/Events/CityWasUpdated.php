<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\City\Events;

use App\Domain\ShopManagement\Entities\City\City;
use App\Shared\Events\Event;

final readonly class CityWasUpdated extends Event
{
    public function __construct(
        public City $city,
    ) {
        parent::__construct();
    }
}
