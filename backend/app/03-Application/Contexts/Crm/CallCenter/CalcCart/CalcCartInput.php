<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\CallCenter\CalcCart;

use App\Application\Contexts\Crm\CallCenter\Shared\ManualDiscountInput;

final readonly class CalcCartInput
{
    /**
     * @param  list<array{variationId: string, quantity: int}>  $items
     */
    public function __construct(
        public string $actingUserId,
        public string $shopId,
        public ?string $regionId,
        public array $items,
        public ManualDiscountInput $manual,
        public ?string $promocode = null,
    ) {}
}
