<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\UpdateCashRegister;

final readonly class UpdateCashRegisterInput
{
    /**
     * @param  array<string, mixed>|null  $checkboxConfig  provided → replace secret, absent → keep
     * @param  array<string, mixed>|null  $privat24Config  provided → replace secret, absent → keep
     */
    public function __construct(
        public string $actingUserId,
        public string $id,
        public string $name,
        public bool $isProduction,
        public bool $enableCash,
        public bool $enableEmailNotification,
        public bool $enableSmsNotification,
        public ?string $shopId,
        public bool $isActive,
        public bool $hasCheckboxConfig,
        public ?array $checkboxConfig,
        public bool $hasPrivat24Config,
        public ?array $privat24Config,
    ) {}
}
