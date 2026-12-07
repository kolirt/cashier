<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\Shared;

use App\Domain\Fiscal\Entities\CashRegister\CashRegister;
use App\Shared\DTOs\DtoResponse;

/**
 * Public projection of a cash register. Secrets are NEVER exposed — the caller
 * only learns whether they are configured (`checkbox_configured`,
 * `has_privat24`).
 */
final readonly class CashRegisterResponse extends DtoResponse
{
    public function __construct(
        public string $id,
        public string $name,
        public bool $isProduction,
        public bool $enableCash,
        public bool $enableEmailNotification,
        public bool $enableSmsNotification,
        public ?string $shopId,
        public bool $isActive,
        public bool $checkboxConfigured,
        public bool $hasPrivat24,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(CashRegister $register): self
    {
        return new self(
            id: $register->getId()->getValueAsString(),
            name: $register->getName(),
            isProduction: $register->getIsProduction(),
            enableCash: $register->getEnableCash(),
            enableEmailNotification: $register->getEnableEmailNotification(),
            enableSmsNotification: $register->getEnableSmsNotification(),
            shopId: $register->getShopId()?->getValueAsString(),
            isActive: $register->getIsActive(),
            checkboxConfigured: $register->isCheckboxConfigured(),
            hasPrivat24: $register->hasPrivat24(),
            createdAt: $register->getCreatedAt()->format('c'),
            updatedAt: $register->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_production' => $this->isProduction,
            'enable_cash' => $this->enableCash,
            'enable_email_notification' => $this->enableEmailNotification,
            'enable_sms_notification' => $this->enableSmsNotification,
            'shop_id' => $this->shopId,
            'is_active' => $this->isActive,
            'checkbox_configured' => $this->checkboxConfigured,
            'has_privat24' => $this->hasPrivat24,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
