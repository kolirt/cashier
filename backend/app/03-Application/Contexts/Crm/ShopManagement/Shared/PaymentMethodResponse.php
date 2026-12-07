<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\Shared;

use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Shared\DTOs\DtoResponse;

final readonly class PaymentMethodResponse extends DtoResponse
{
    /**
     * @param  array<string, string>  $name
     * @param  array{merchant_account: string}|null  $wayforpayConfig  The merchant
     *                                                                 secret is write-only and never leaves the backend.
     */
    public function __construct(
        public string $id,
        public string $regionId,
        public array $name,
        public string $type,
        public string $checkboxPaymentType,
        public ?array $wayforpayConfig,
        public bool $isActive,
        public int $sortOrder,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(PaymentMethod $paymentMethod): self
    {
        $config = $paymentMethod->getWayforpayConfig();

        return new self(
            id: $paymentMethod->getId()->getValueAsString(),
            regionId: $paymentMethod->getRegionId()->getValueAsString(),
            name: $paymentMethod->getName()->toArray(),
            type: $paymentMethod->getType()->getValue(),
            checkboxPaymentType: $paymentMethod->getCheckboxPaymentType()->getValue(),
            wayforpayConfig: is_null($config) ? null : ['merchant_account' => $config->getMerchantAccount()],
            isActive: $paymentMethod->getIsActive()->getValue(),
            sortOrder: $paymentMethod->getSortOrder()->getValue(),
            createdAt: $paymentMethod->getCreatedAt()->format('c'),
            updatedAt: $paymentMethod->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->regionId,
            'name' => (object) $this->name,
            'type' => $this->type,
            'checkbox_payment_type' => $this->checkboxPaymentType,
            'wayforpay_config' => is_null($this->wayforpayConfig) ? null : (object) [
                'merchant_account' => $this->wayforpayConfig['merchant_account'],
                'is_configured' => true,
            ],
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
