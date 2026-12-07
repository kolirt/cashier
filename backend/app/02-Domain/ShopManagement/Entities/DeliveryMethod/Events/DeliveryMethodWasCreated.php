<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\DeliveryMethod\Events;

use App\Domain\ShopManagement\Entities\DeliveryMethod\DeliveryMethod;
use App\Shared\Events\Event;

final readonly class DeliveryMethodWasCreated extends Event
{
    public function __construct(
        public DeliveryMethod $deliveryMethod,
    ) {
        parent::__construct();
    }
}
