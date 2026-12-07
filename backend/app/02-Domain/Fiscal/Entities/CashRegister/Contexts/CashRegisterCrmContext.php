<?php

declare(strict_types=1);

namespace App\Domain\Fiscal\Entities\CashRegister\Contexts;

use App\Domain\Fiscal\Entities\CashRegister\CashRegister;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;

/**
 * CRM mutation surface for a cash register. Secret configs are replaced only
 * when a fresh value is supplied — passing null leaves the stored secret
 * untouched (write-only secret semantics), which the use case decides.
 */
final readonly class CashRegisterCrmContext
{
    public function __construct(
        private CashRegister $cashRegister,
    ) {}

    /**
     * @param  array<string, mixed>|null  $checkboxConfig
     * @param  array<string, mixed>|null  $privat24Config
     */
    public static function create(
        string $name,
        ?array $checkboxConfig,
        bool $isProduction,
        bool $enableCash,
        bool $enableEmailNotification,
        bool $enableSmsNotification,
        ?array $privat24Config,
        ?ShopId $shopId,
        bool $isActive,
    ): self {
        $register = CashRegister::create(
            name: $name,
            checkboxConfig: $checkboxConfig,
            isProduction: $isProduction,
            enableCash: $enableCash,
            enableEmailNotification: $enableEmailNotification,
            enableSmsNotification: $enableSmsNotification,
            privat24Config: $privat24Config,
            shopId: $shopId,
            isActive: $isActive,
        );

        return new self($register);
    }

    public function rename(string $name): self
    {
        $this->cashRegister->changeName($name);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $checkboxConfig
     */
    public function reconfigureCheckbox(array $checkboxConfig): self
    {
        $this->cashRegister->changeCheckboxConfig($checkboxConfig);

        return $this;
    }

    /**
     * @param  array<string, mixed>|null  $privat24Config
     */
    public function reconfigurePrivat24(?array $privat24Config): self
    {
        $this->cashRegister->changePrivat24Config($privat24Config);

        return $this;
    }

    public function setProduction(bool $isProduction): self
    {
        $this->cashRegister->changeIsProduction($isProduction);

        return $this;
    }

    public function setFlags(bool $enableCash, bool $enableEmail, bool $enableSms): self
    {
        $this->cashRegister->changeEnableCash($enableCash);
        $this->cashRegister->changeEnableEmailNotification($enableEmail);
        $this->cashRegister->changeEnableSmsNotification($enableSms);

        return $this;
    }

    public function assignShop(?ShopId $shopId): self
    {
        $this->cashRegister->changeShopId($shopId);

        return $this;
    }

    public function setActive(bool $isActive): self
    {
        $this->cashRegister->changeIsActive($isActive);

        return $this;
    }

    public function toggleActive(): self
    {
        $this->cashRegister->changeIsActive(!$this->cashRegister->getIsActive());

        return $this;
    }

    public function getCashRegister(): CashRegister
    {
        return $this->cashRegister;
    }
}
