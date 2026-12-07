<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\UpdateShop;

final readonly class UpdateShopInput
{
    /**
     * @param  list<string>  $languages
     * @param  list<string>  $authMethods
     * @param  array<string, mixed>|null  $smtpConfig
     */
    public function __construct(
        public string $actingUserId,
        public string $id,
        public string $name,
        public string $type,
        public ?string $domain,
        public array $languages,
        public array $authMethods,
        public bool $hasSmtpConfig = false,
        public ?array $smtpConfig = null,
    ) {}
}
