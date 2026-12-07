<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Shop\Events;

use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Events\Event;

final readonly class ShopWasDeleted extends Event
{
    public function __construct(
        public ShopId $shopId,
    ) {
        parent::__construct();
    }
}
