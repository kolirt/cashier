<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Checkout;

final readonly class CheckoutInput
{
    /**
     * @param  list<CheckoutPosition>  $positions
     * @param  list<CheckoutBonusWithdraw>  $bonusWithdraw
     */
    public function __construct(
        public string $shopId,
        public array $positions,
        public string $deliveryType,
        public string $paymentMethodId,
        public ?string $clientId = null,
        public ?string $customerPhone = null,
        public ?string $customerFirstName = null,
        public ?string $customerEmail = null,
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
        public ?string $deliveryDate = null,
        public ?string $deliveryTime = null,
        public ?string $promocode = null,
        public ?string $certificateCode = null,
        public array $bonusWithdraw = [],
        public bool $needReceipt = false,
        public bool $autoConfirm = false,
        public int $personCount = 1,
    ) {}
}
