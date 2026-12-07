<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\Events;

use App\Domain\Ordering\Entities\Order\Order;
use App\Shared\Events\Event;

final readonly class OrderWasCreated extends Event
{
    public function __construct(
        public Order $order,
    ) {
        parent::__construct();
    }

    public function subjectType(): string
    {
        return 'order';
    }

    public function subjectId(): string
    {
        return $this->order->getId()->getValueAsString();
    }
}
