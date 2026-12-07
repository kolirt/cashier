<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Shop\Traits;

use App\Domain\ShopManagement\Entities\Shop\Enums\ShopType;
use DomainException;

trait ShopGuards
{
    /**
     * Enforce every shop invariant. Domain uniqueness lives in the application
     * layer (it needs the repository). Type-conditional invariants: a web shop
     * is a storefront and must carry a domain; a Glovo shop is a purely
     * inbound integration point (webhook + external store ids) — it has NO
     * domain and NO client auth methods. Languages stay mandatory for every
     * type: the catalog's TranslatableString content needs a resolvable
     * default locale (Glovo shops default to `uk` at the API boundary).
     */
    public function guard(): void
    {
        $locales = $this->languages->toArray();

        if ($locales === []) {
            throw new DomainException('Список мов магазину не може бути порожнім.');
        }

        if (!$this->languages->contains($this->languages->default())) {
            throw new DomainException('Мова за замовчуванням повинна бути у списку мов магазину.');
        }

        if ($this->type === ShopType::Web && is_null($this->domain)) {
            throw new DomainException('Web-магазин повинен мати домен.');
        }

        if ($this->type === ShopType::Glovo) {
            if (!is_null($this->domain)) {
                throw new DomainException('Glovo-магазин не може мати домен.');
            }

            if (!$this->authMethods->isEmpty()) {
                throw new DomainException('Glovo-магазин не може мати методи авторизації клієнтів.');
            }
        }
    }
}
