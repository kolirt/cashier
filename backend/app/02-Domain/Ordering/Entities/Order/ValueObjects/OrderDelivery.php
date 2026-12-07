<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\ValueObjects;

use App\Domain\Ordering\Entities\Order\Enums\DeliveryType;
use DomainException;

/**
 * When the order should be delivered: `now` (asap) or `preorder` for a specific
 * date/time. A preorder must carry both a date and a time.
 */
final readonly class OrderDelivery
{
    public function __construct(
        public DeliveryType $type,
        public ?string $date = null,
        public ?string $time = null,
    ) {
        if ($type === DeliveryType::Preorder && (is_null($date) || is_null($time))) {
            throw new DomainException('Передзамовлення потребує дати й часу доставки.');
        }
    }
}
