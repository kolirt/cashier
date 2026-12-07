<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects;

use DomainException;

/**
 * WayForPay merchant credentials. The secret is write-only at the API level:
 * it is persisted encrypted and never leaves the backend in a response.
 */
final readonly class WayforpayConfig
{
    public function __construct(
        private string $merchantAccount,
        private string $merchantSecret,
    ) {
        if (empty($merchantAccount)) {
            throw new DomainException('Merchant account WayForPay не може бути порожнім.');
        }

        if (empty($merchantSecret)) {
            throw new DomainException('Merchant secret WayForPay не може бути порожнім.');
        }
    }

    /**
     * @param  array<string, string>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            merchantAccount: (string) ($data['merchant_account'] ?? ''),
            merchantSecret: (string) ($data['merchant_secret'] ?? ''),
        );
    }

    public function getMerchantAccount(): string
    {
        return $this->merchantAccount;
    }

    public function getMerchantSecret(): string
    {
        return $this->merchantSecret;
    }

    /**
     * @return array{merchant_account: string, merchant_secret: string}
     */
    public function toArray(): array
    {
        return [
            'merchant_account' => $this->merchantAccount,
            'merchant_secret' => $this->merchantSecret,
        ];
    }
}
