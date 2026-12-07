<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Orders\GetOrder;

final readonly class GetOrderInput
{
    public function __construct(
        public string $actingUserId,
        public string $id,
    ) {}
}
