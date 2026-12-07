<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Fiscal\CreateCashRegister;

final readonly class CreateCashRegisterInput
{
    /**
     * @param  array<string, mixed>|null  $checkboxConfig
     * @param  array<string, mixed>|null  $privat24Config
     */
    public function __construct(
        public string $actingUserId,
        public string $name,
        public ?array $checkboxConfig,
        public bool $isProduction,
        public bool $enableCash,
        public bool $enableEmailNotification,
        public bool $enableSmsNotification,
        public ?array $privat24Config,
        public ?string $shopId,
        public bool $isActive,
    ) {}
}
