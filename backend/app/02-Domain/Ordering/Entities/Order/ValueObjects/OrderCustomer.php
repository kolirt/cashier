<?php

declare(strict_types=1);

namespace App\Domain\Ordering\Entities\Order\ValueObjects;

use DomainException;

/**
 * The person placing the order — a snapshot taken at checkout (a guest or the
 * authenticated client). The phone is always required; name and email are
 * optional contact details.
 */
final readonly class OrderCustomer
{
    public function __construct(
        public string $phone,
        public ?string $firstName = null,
        public ?string $email = null,
    ) {
        if (trim($phone) === '') {
            throw new DomainException('Телефон замовника обов’язковий.');
        }
    }
}
