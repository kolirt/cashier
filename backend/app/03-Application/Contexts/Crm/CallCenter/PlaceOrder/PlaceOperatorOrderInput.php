<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\CallCenter\PlaceOrder;

use App\Application\Contexts\Crm\CallCenter\Shared\ManualDiscountInput;

final readonly class PlaceOperatorOrderInput
{
    /**
     * @param  list<array{variationId: string, quantity: int}>  $items
     */
    public function __construct(
        public string $actingUserId,
        public string $shopId,
        public ?string $regionId,
        public array $items,
        public string $customerPhone,
        public ?string $customerFirstName,
        public ?string $customerEmail,
        public string $paymentMethodId,
        public string $deliveryType,
        public ManualDiscountInput $manual,
        public ?string $deliveryDate = null,
        public ?string $deliveryTime = null,
        public ?float $lat = null,
        public ?float $lng = null,
        public ?string $cityId = null,
        public ?string $street = null,
        public ?string $house = null,
        public ?string $flat = null,
        public ?string $porch = null,
        public ?string $code = null,
        public ?string $floor = null,
        public ?string $comment = null,
        public ?string $promocode = null,
        public ?string $clientId = null,
        public bool $needReceipt = false,
        public int $personCount = 1,
    ) {}
}
