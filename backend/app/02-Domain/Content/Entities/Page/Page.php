<?php

declare(strict_types=1);

namespace App\Domain\Content\Entities\Page;

use App\Domain\Content\Entities\Page\Traits\PageGuards;
use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\Enums\PageType;
use App\Domain\Content\ValueObjects\PageKey;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Entities\Entity;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

/**
 * A content page of a shop (port of the medis pages mechanism). System pages
 * come from the SystemPageRegistry per shop and are undeletable; custom pages
 * are managed from the CRM. The editable content lives in the page's blocks
 * (PageAddition).
 */
final class Page extends Entity
{
    use PageGuards;

    public function __construct(
        protected PageId $id,
        protected ShopId $shopId,
        protected PageType $type,
        protected PageKey $key,
        protected TranslatableString $title,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        ShopId $shopId,
        PageType $type,
        PageKey $key,
        TranslatableString $title,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: PageId::generate(),
            shopId: $shopId,
            type: $type,
            key: $key,
            title: $title,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    public function isSystem(): bool
    {
        return $this->type === PageType::System;
    }

    protected function changeable(): array
    {
        return ['title'];
    }
}
