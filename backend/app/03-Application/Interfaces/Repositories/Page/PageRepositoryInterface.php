<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Page;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Content\Entities\Page\Page;
use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\ValueObjects\PageKey;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\PaginatedResult;
use Closure;

interface PageRepositoryInterface
{
    public function find(PageId $id): ?Page;

    public function findByKey(ShopId $shopId, PageKey $key): ?Page;

    /** @return PaginatedResult<Page> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(Page $page): void;

    public function delete(PageId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
