<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreatePaymentMethod;

final readonly class CreatePaymentMethodInput
{
    /**
     * @param  array<string, string>  $name  Locale => value map.
     * @param  array{merchant_account: string, merchant_secret: string}|null  $wayforpayConfig
     */
    public function __construct(
        public string $actingUserId,
        public string $regionId,
        public array $name,
        public string $type,
        public string $checkboxPaymentType,
        public ?array $wayforpayConfig,
        public bool $isActive,
        public int $sortOrder,
    ) {}
}
