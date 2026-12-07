<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\DeliveryMethod\Events;

use App\Domain\ShopManagement\Entities\DeliveryMethod\ValueObjects\DeliveryMethodId;
use App\Shared\Events\Event;

final readonly class DeliveryMethodWasDeleted extends Event
{
    public function __construct(
        public DeliveryMethodId $deliveryMethodId,
    ) {
        parent::__construct();
    }
}
