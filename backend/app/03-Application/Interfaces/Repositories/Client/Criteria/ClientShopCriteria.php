<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Client\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class ClientShopCriteria implements CriteriaInterface
{
    public function __construct(
        public string $shopId,
    ) {}
}
