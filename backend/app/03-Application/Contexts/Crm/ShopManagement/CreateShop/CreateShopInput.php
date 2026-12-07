<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\CreateShop;

final readonly class CreateShopInput
{
    /**
     * @param  list<string>  $languages
     * @param  list<string>  $authMethods
     * @param  array<string, mixed>|null  $smtpConfig
     */
    public function __construct(
        public string $actingUserId,
        public string $name,
        public string $type,
        public ?string $domain,
        public array $languages,
        public array $authMethods,
        public bool $isActive,
        public ?array $smtpConfig = null,
    ) {}
}
