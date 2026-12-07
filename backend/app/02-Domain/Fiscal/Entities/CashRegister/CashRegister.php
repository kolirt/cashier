<?php

declare(strict_types=1);

namespace App\Domain\Fiscal\Entities\CashRegister;

use App\Domain\Fiscal\Entities\CashRegister\Traits\CashRegisterGuards;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

/**
 * A global Checkbox cash register. It is NOT owned by a shop — one register
 * signs receipts for several shops (the shop_id is an informational default
 * only). Secrets (Checkbox login/password/license key, Privat24 token/proxy)
 * live in encrypted config arrays and are never exposed in a response.
 *
 * @property-read array<string, mixed>|null $checkboxConfig
 * @property-read array<string, mixed>|null $privat24Config
 */
final class CashRegister extends Entity
{
    use CashRegisterGuards;

    /**
     * @param  array<string, mixed>|null  $checkboxConfig
     * @param  array<string, mixed>|null  $privat24Config
     */
    public function __construct(
        protected CashRegisterId $id,
        protected string $name,
        protected ?array $checkboxConfig,
        protected bool $isProduction,
        protected bool $enableCash,
        protected bool $enableEmailNotification,
        protected bool $enableSmsNotification,
        protected ?array $privat24Config,
        protected ?ShopId $shopId,
        protected bool $isActive,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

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
        $date = new DateTimeImmutable;

        $entity = new self(
            id: CashRegisterId::generate(),
            name: $name,
            checkboxConfig: $checkboxConfig,
            isProduction: $isProduction,
            enableCash: $enableCash,
            enableEmailNotification: $enableEmailNotification,
            enableSmsNotification: $enableSmsNotification,
            privat24Config: $privat24Config,
            shopId: $shopId,
            isActive: $isActive,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    public function isCheckboxConfigured(): bool
    {
        $config = $this->checkboxConfig ?? [];

        return !empty($config['login'] ?? null)
            && !empty($config['password'] ?? null)
            && !empty($config['license_key'] ?? null);
    }

    public function hasPrivat24(): bool
    {
        $config = $this->privat24Config ?? [];

        return !empty($config['token'] ?? null);
    }

    public function getCheckboxLogin(): ?string
    {
        return $this->checkboxConfig['login'] ?? null;
    }

    public function getCheckboxPassword(): ?string
    {
        return $this->checkboxConfig['password'] ?? null;
    }

    public function getCheckboxLicenseKey(): ?string
    {
        return $this->checkboxConfig['license_key'] ?? null;
    }

    protected function changeable(): array
    {
        return [
            'name',
            'checkboxConfig',
            'isProduction',
            'enableCash',
            'enableEmailNotification',
            'enableSmsNotification',
            'privat24Config',
            'shopId',
            'isActive',
        ];
    }
}
