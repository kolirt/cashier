<?php

declare(strict_types=1);

namespace App\Domain\Content\Entities\Page\Contexts;

use App\Domain\Content\Entities\Page\Events\PageWasCreated;
use App\Domain\Content\Entities\Page\Events\PageWasDeleted;
use App\Domain\Content\Entities\Page\Events\PageWasUpdated;
use App\Domain\Content\Entities\Page\Page;
use App\Domain\Content\Enums\PageType;
use App\Domain\Content\ValueObjects\PageKey;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\ValueObjects\TranslatableString;
use DomainException;

final readonly class PageCrmContext
{
    public function __construct(
        private Page $page,
    ) {}

    public static function create(
        ShopId $shopId,
        PageType $type,
        PageKey $key,
        TranslatableString $title,
    ): self {
        $page = Page::create(
            shopId: $shopId,
            type: $type,
            key: $key,
            title: $title,
        );

        $page->recordEvent(new PageWasCreated($page));

        return new self($page);
    }

    public function rename(TranslatableString $title): self
    {
        $this->page->changeTitle($title);
        $this->page->guard();

        return $this;
    }

    /**
     * Only custom pages may be deleted — system pages belong to the registry.
     */
    public function ensureDeletable(): self
    {
        if ($this->page->isSystem()) {
            throw new DomainException('Системну сторінку не можна видалити.');
        }

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->page->recordEvent(new PageWasUpdated($this->page));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->page->recordEvent(new PageWasDeleted($this->page->getId()));

        return $this;
    }

    public function getPage(): Page
    {
        return $this->page;
    }
}
