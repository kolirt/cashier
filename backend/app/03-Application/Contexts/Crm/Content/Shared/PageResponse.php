<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Content\Shared;

use App\Domain\Content\Entities\Page\Page;
use App\Shared\DTOs\DtoResponse;

final readonly class PageResponse extends DtoResponse
{
    /**
     * @param  array<string, string>  $title
     */
    public function __construct(
        public string $id,
        public string $shopId,
        public string $type,
        public string $key,
        public array $title,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromEntity(Page $page): self
    {
        return new self(
            id: $page->getId()->getValueAsString(),
            shopId: $page->getShopId()->getValueAsString(),
            type: $page->getType()->getValue(),
            key: $page->getKey()->getValue(),
            title: $page->getTitle()->toArray(),
            createdAt: $page->getCreatedAt()->format('c'),
            updatedAt: $page->getUpdatedAt()->format('c'),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'shop_id' => $this->shopId,
            'type' => $this->type,
            'key' => $this->key,
            'title' => (object) $this->title,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
