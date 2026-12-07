<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\PaymentMethod\Events;

use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Shared\Events\Event;

final readonly class PaymentMethodWasDeleted extends Event
{
    public function __construct(
        public PaymentMethodId $paymentMethodId,
    ) {
        parent::__construct();
    }
}
