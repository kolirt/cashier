<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\FiscalCondition\Criteria;

use App\Application\Interfaces\Repositories\CriteriaInterface;

final readonly class FiscalConditionShopCriteria implements CriteriaInterface
{
    /**
     * @param  list<string>  $shopIds
     */
    public function __construct(
        public array $shopIds,
    ) {}
}
