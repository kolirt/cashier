<?php

declare(strict_types=1);

namespace App\Domain\Promo\Entities\Promocode\Events;

use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Shared\Events\Event;

final readonly class PromocodeWasUpdated extends Event
{
    public function __construct(
        public Promocode $promocode,
    ) {
        parent::__construct();
    }
}
