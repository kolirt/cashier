<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\Shared;

use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Shared\DTOs\DtoResponse;

final readonly class ShopResponse extends DtoResponse
{
    /**
     * @param  list<string>  $languages
     * @param  list<string>  $authMethods
     * @param  array<string, mixed>|null  $smtpConfig
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $type,
        public ?string $domain,
        public ?string $apiDomain,
        public array $languages,
        public string $defaultLanguage,
        public array $authMethods,
        public ?array $smtpConfig,
        public bool $isActive,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Shop $shop): self
    {
        return new self(
            id: $shop->getId()->getValueAsString(),
            name: $shop->getName()->getValue(),
            type: $shop->getType()->getValue(),
            domain: $shop->getDomain()?->getValue(),
            apiDomain: $shop->getDomain()?->apiDomain(),
            languages: $shop->getLanguages()->toArray(),
            defaultLanguage: $shop->getLanguages()->default(),
            authMethods: $shop->getAuthMethods()->toArray(),
            smtpConfig: $shop->getSmtpConfig()?->toPublicArray(),
            isActive: $shop->getIsActive()->getValue(),
            createdAt: $shop->getCreatedAt()->format('c'),
            updatedAt: $shop->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'domain' => $this->domain,
            'api_domain' => $this->apiDomain,
            'languages' => $this->languages,
            'default_language' => $this->defaultLanguage,
            'auth_methods' => $this->authMethods,
            'smtp_config' => $this->smtpConfig,
            'is_active' => $this->isActive,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
