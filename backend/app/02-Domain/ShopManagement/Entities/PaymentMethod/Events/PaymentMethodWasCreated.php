<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\PaymentMethod\Events;

use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Shared\Events\Event;

final readonly class PaymentMethodWasCreated extends Event
{
    public function __construct(
        public PaymentMethod $paymentMethod,
    ) {
        parent::__construct();
    }
}
