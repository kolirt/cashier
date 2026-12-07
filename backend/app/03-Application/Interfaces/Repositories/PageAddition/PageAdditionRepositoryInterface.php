<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\PageAddition;

use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\Entities\PageAddition\PageAddition;
use App\Domain\Content\Entities\PageAddition\ValueObjects\PageAdditionId;

interface PageAdditionRepositoryInterface
{
    public function find(PageAdditionId $id): ?PageAddition;

    /**
     * All blocks of a page, ordered by their sort order.
     *
     * @return list<PageAddition>
     */
    public function listByPage(PageId $pageId): array;

    public function save(PageAddition $addition): void;
}
