<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Street\Events;

use App\Domain\ShopManagement\Entities\Street\Street;
use App\Shared\Events\Event;

final readonly class StreetWasCreated extends Event
{
    public function __construct(
        public Street $street,
    ) {
        parent::__construct();
    }
}
