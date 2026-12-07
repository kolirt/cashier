<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Street\Events;

use App\Domain\ShopManagement\Entities\Street\ValueObjects\StreetId;
use App\Shared\Events\Event;

final readonly class StreetWasDeleted extends Event
{
    public function __construct(
        public StreetId $streetId,
    ) {
        parent::__construct();
    }
}
