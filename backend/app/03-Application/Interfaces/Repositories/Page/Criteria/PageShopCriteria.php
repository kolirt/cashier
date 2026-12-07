<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Page\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class PageShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
