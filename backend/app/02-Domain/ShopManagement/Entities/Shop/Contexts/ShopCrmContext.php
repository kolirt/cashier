<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Shop\Contexts;

use App\Domain\ShopManagement\Entities\Shop\Enums\ShopType;
use App\Domain\ShopManagement\Entities\Shop\Events\ShopWasCreated;
use App\Domain\ShopManagement\Entities\Shop\Events\ShopWasDeleted;
use App\Domain\ShopManagement\Entities\Shop\Events\ShopWasUpdated;
use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopAuthMethods;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopDomain;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopLanguages;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopName;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\SmtpConfig;
use App\Domain\ShopManagement\ValueObjects\IsActive;

final readonly class ShopCrmContext
{
    public function __construct(
        private Shop $shop,
    ) {}

    public static function create(
        ShopName $name,
        ShopType $type,
        ?ShopDomain $domain,
        ShopLanguages $languages,
        ShopAuthMethods $authMethods,
        IsActive $isActive,
        ?SmtpConfig $smtpConfig = null,
    ): self {
        $shop = Shop::create(
            name: $name,
            type: $type,
            domain: $domain,
            languages: $languages,
            authMethods: $authMethods,
            isActive: $isActive,
            smtpConfig: $smtpConfig,
        );

        $shop->recordEvent(new ShopWasCreated($shop));

        return new self($shop);
    }

    public function changeSmtpConfig(?SmtpConfig $smtpConfig): self
    {
        $this->shop->changeSmtpConfig($smtpConfig);

        return $this;
    }

    public function rename(ShopName $name): self
    {
        $this->shop->changeName($name);

        return $this;
    }

    public function changeType(ShopType $type): self
    {
        $this->shop->changeType($type);

        return $this;
    }

    public function changeDomain(?ShopDomain $domain): self
    {
        $this->shop->changeDomain($domain);

        return $this;
    }

    public function changeLanguages(ShopLanguages $languages): self
    {
        $this->shop->changeLanguages($languages);

        return $this;
    }

    public function changeAuthMethods(ShopAuthMethods $authMethods): self
    {
        $this->shop->changeAuthMethods($authMethods);

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->shop->changeIsActive($isActive);

        return $this;
    }

    public function recordUpdated(): self
    {
        // The shop invariants are cross-field (type <-> domain <-> auth
        // methods), so they are enforced once after the whole mutation chain.
        $this->shop->guard();

        $this->shop->recordEvent(new ShopWasUpdated($this->shop));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->shop->recordEvent(new ShopWasDeleted($this->shop->getId()));

        return $this;
    }

    public function getShop(): Shop
    {
        return $this->shop;
    }
}
