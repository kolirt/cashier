<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Shop;

use App\Domain\ShopManagement\Entities\Shop\Enums\ShopType;
use App\Domain\ShopManagement\Entities\Shop\Traits\ShopGuards;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopAuthMethods;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopLanguages;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopName;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\SmtpConfig;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\Entities\Entity;
use DateTimeImmutable;

final class Shop extends Entity
{
    use ShopGuards;

    public function __construct(
        protected ShopId $id,
        protected ShopName $name,
        protected ShopType $type,
        protected ?ShopDomain $domain,
        protected ShopLanguages $languages,
        protected ShopAuthMethods $authMethods,
        protected ?SmtpConfig $smtpConfig,
        protected IsActive $isActive,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        ShopName $name,
        ShopType $type,
        ?ShopDomain $domain,
        ShopLanguages $languages,
        ShopAuthMethods $authMethods,
        IsActive $isActive,
        ?SmtpConfig $smtpConfig = null,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: ShopId::generate(),
            name: $name,
            type: $type,
            domain: $domain,
            languages: $languages,
            authMethods: $authMethods,
            smtpConfig: $smtpConfig,
            isActive: $isActive,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    protected function changeable(): array
    {
        return ['name', 'type', 'domain', 'languages', 'authMethods', 'smtpConfig', 'isActive'];
    }
}
