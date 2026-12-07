<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Storefront\GetPage;

use App\Application\Contexts\Crm\Content\Shared\PageResponse;
use App\Application\Interfaces\Repositories\Page\PageRepositoryInterface;
use App\Domain\Content\ValueObjects\PageKey;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class GetPageUseCase
{
    public function __construct(
        private PageRepositoryInterface $pages,
    ) {}

    public function execute(string $shopId, string $key): PageResponse
    {
        $page = $this->pages->findByKey(ShopId::fromString($shopId), PageKey::fromString($key));

        if (is_null($page)) {
            throw EntityNotFoundException::create('Page', $key);
        }

        return PageResponse::fromEntity($page);
    }
}
