<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Shop\Events;

use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Shared\Events\Event;

final readonly class ShopWasUpdated extends Event
{
    public function __construct(
        public Shop $shop,
    ) {
        parent::__construct();
    }
}
